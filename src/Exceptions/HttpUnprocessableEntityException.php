<?php

declare(strict_types=1);

namespace App\Exceptions;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpSpecializedException;

/**
 * 422 — the JSON was well-formed but failed validation.
 * Carries a field => [messages] map that the error renderer adds to the response.
 */
class HttpUnprocessableEntityException extends HttpSpecializedException
{
    protected $code = 422;
    protected $message = 'Validation failed.';
    protected string $title = '422 Unprocessable Entity';
    protected string $description = 'One or more fields are invalid.';

    /** @var array<string, string[]> */
    private array $errors = [];

    /** @param array<string, string[]> $errors */
    public function __construct(ServerRequestInterface $request, array $errors, ?string $message = null)
    {
        parent::__construct($request, $message);
        $this->errors = $errors;
    }

    /** @return array<string, string[]> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
