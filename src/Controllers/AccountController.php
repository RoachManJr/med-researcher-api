<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\HttpConflictException;
use App\Exceptions\HttpUnprocessableEntityException;
use App\Helpers\InputValidator;
use App\Helpers\JwtService;
use App\Models\UserModel;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpUnauthorizedException;

final class AccountController extends BaseController
{
    public function __construct(
        private readonly UserModel $users,
        private readonly JwtService $jwt,
    ) {
    }

    /** POST /account — register a new API user. */
    public function register(Request $request, Response $response): Response
    {
        $data = $this->body($request);
        $errors = InputValidator::validate($data, UserModel::REGISTER_FIELDS, true);
        if ($errors !== []) {
            throw new HttpUnprocessableEntityException($request, $errors);
        }

        $email = strtolower(trim($data['email']));
        if ($this->users->findByEmail($email) !== null) {
            throw new HttpConflictException($request, 'An account with this email already exists.');
        }

        $id = $this->users->create(trim($data['first_name']), trim($data['last_name']), $email, $data['password']);

        return $this->json($response, [
            'message' => 'Account created. Use POST /token to get an access token.',
            'user'    => [
                'user_id'    => $id,
                'first_name' => trim($data['first_name']),
                'last_name'  => trim($data['last_name']),
                'email'      => $email,
            ],
        ], 201);
    }

    /** POST /token — exchange email + password for a JWT. */
    public function login(Request $request, Response $response): Response
    {
        $data = $this->body($request);
        $errors = InputValidator::validate($data, UserModel::LOGIN_FIELDS, true);
        if ($errors !== []) {
            throw new HttpUnprocessableEntityException($request, $errors);
        }

        $user = $this->users->findByEmail(strtolower(trim($data['email'])));
        if ($user === null || !password_verify($data['password'], $user['password_hash'])) {
            throw new HttpUnauthorizedException($request, 'Invalid email or password.');
        }

        return $this->json($response, $this->jwt->issue($user));
    }
}
