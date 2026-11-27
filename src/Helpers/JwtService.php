<?php

declare(strict_types=1);

namespace App\Helpers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;

/** Issues and verifies HS256 JSON Web Tokens. */
final class JwtService
{
    private const ALGORITHM = 'HS256';

    /** @param array{secret: string, issuer: string, ttl_minutes: int} $config */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * @param array<string, mixed> $user row from the users table
     * @return array{token: string, token_type: string, expires_in: int}
     */
    public function issue(array $user): array
    {
        $now = time();
        $ttl = $this->config['ttl_minutes'] * 60;

        $payload = [
            'iss'   => $this->config['issuer'],
            'sub'   => (int) $user['user_id'],
            'email' => $user['email'],
            'iat'   => $now,
            'exp'   => $now + $ttl,
        ];

        return [
            'token'      => JWT::encode($payload, $this->secret(), self::ALGORITHM),
            'token_type' => 'Bearer',
            'expires_in' => $ttl,
        ];
    }

    /**
     * Returns the decoded claims, or throws if the token is invalid/expired.
     *
     * @return array<string, mixed>
     */
    public function verify(string $token): array
    {
        $decoded = JWT::decode($token, new Key($this->secret(), self::ALGORITHM));

        if (($decoded->iss ?? null) !== $this->config['issuer']) {
            throw new RuntimeException('Invalid token issuer.');
        }

        return (array) $decoded;
    }

    private function secret(): string
    {
        $secret = $this->config['secret'];
        if (strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET must be set in .env and be at least 32 characters long.');
        }

        return $secret;
    }
}
