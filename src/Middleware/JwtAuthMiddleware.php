<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\JwtService;
use Firebase\JWT\ExpiredException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpUnauthorizedException;
use Throwable;

/**
 * Reads are public; writes (POST, PUT, DELETE...) need "Authorization: Bearer <token>".
 * On success the token's claims are stored in the "user" request attribute.
 */
final class JwtAuthMiddleware implements MiddlewareInterface
{
    private const PUBLIC_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (in_array($request->getMethod(), self::PUBLIC_METHODS, true)) {
            return $handler->handle($request);
        }

        $header = $request->getHeaderLine('Authorization');
        if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            throw new HttpUnauthorizedException($request, 'Missing bearer token. Get one from POST /token and send "Authorization: Bearer <token>".');
        }

        try {
            $claims = $this->jwt->verify($matches[1]);
        } catch (ExpiredException) {
            throw new HttpUnauthorizedException($request, 'Token has expired. Request a new one from POST /token.');
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), 'JWT_SECRET')) {
                throw $e; // server misconfiguration -> 500
            }
            throw new HttpUnauthorizedException($request, 'Invalid token.');
        } catch (Throwable) {
            throw new HttpUnauthorizedException($request, 'Invalid token.');
        }

        return $handler->handle($request->withAttribute('user', $claims));
    }
}
