<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Exceptions\HttpUnprocessableEntityException;
use Slim\Exception\HttpException;
use Slim\Interfaces\ErrorRendererInterface;
use Throwable;

/**
 * Renders every error as:
 * { "error": { "status": 404, "title": "...", "message": "...", "errors": {...} } }
 */
final class JsonErrorRenderer implements ErrorRendererInterface
{
    public function __invoke(Throwable $exception, bool $displayErrorDetails): string
    {
        if ($exception instanceof HttpException) {
            $error = [
                'status'  => $exception->getCode(),
                'title'   => $exception->getTitle(),
                'message' => $exception->getMessage(),
            ];
        } else {
            // Unexpected error (PDO failure, bug...). Hide internals unless debugging.
            $error = [
                'status'  => 500,
                'title'   => '500 Internal Server Error',
                'message' => $displayErrorDetails ? $exception->getMessage() : 'An unexpected error occurred.',
            ];
        }

        if ($exception instanceof HttpUnprocessableEntityException) {
            $error['errors'] = $exception->getErrors();
        }

        if ($displayErrorDetails && !($exception instanceof HttpException)) {
            $error['exception'] = [
                'type' => $exception::class,
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];
        }

        return (string) json_encode(['error' => $error], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
