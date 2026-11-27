<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;

abstract class BaseController
{
    protected function json(Response $response, mixed $data, int $status = 200): Response
    {
        $response->getBody()->write((string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    /**
     * Returns the parsed JSON body as an associative array (a JSON object).
     *
     * @return array<string, mixed>
     */
    protected function body(Request $request): array
    {
        $body = $request->getParsedBody();

        if (!is_array($body) || ($body !== [] && array_is_list($body))) {
            throw new HttpBadRequestException(
                $request,
                'Request body must be a JSON object. Check the JSON syntax and send Content-Type: application/json.'
            );
        }

        return $body;
    }
}
