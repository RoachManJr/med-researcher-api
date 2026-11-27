<?php

declare(strict_types=1);

namespace App\Exceptions;

use Slim\Exception\HttpSpecializedException;

/** 409 — e.g. email already registered, or a link that already exists. */
class HttpConflictException extends HttpSpecializedException
{
    protected $code = 409;
    protected $message = 'Conflict.';
    protected string $title = '409 Conflict';
    protected string $description = 'The request conflicts with the current state of the resource.';
}
