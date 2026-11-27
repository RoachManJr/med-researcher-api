<?php

declare(strict_types=1);

use App\Helpers\Env;
use App\Helpers\JwtService;
use Psr\Container\ContainerInterface;

return [
    'settings' => static fn (): array => [
        'base_path'             => rtrim((string) Env::get('APP_BASE_PATH', ''), '/'),
        'display_error_details' => filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
        'db' => [
            'host'     => Env::get('DB_HOST', '127.0.0.1'),
            'port'     => (int) (Env::get('DB_PORT', '3306')),
            'database' => Env::get('DB_NAME', 'med_researchers'),
            'username' => Env::get('DB_USER', 'root'),
            'password' => Env::get('DB_PASS', ''),
        ],
        'jwt' => [
            'secret'     => Env::get('JWT_SECRET', ''),
            'issuer'     => Env::get('JWT_ISSUER', 'med-researchers-api'),
            'ttl_minutes'=> (int) (Env::get('JWT_TTL_MINUTES', '60')),
        ],
    ],

    PDO::class => static function (ContainerInterface $c): PDO {
        $db = $c->get('settings')['db'];
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['database']);

        return new PDO($dsn, $db['username'], $db['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    },

    JwtService::class => static function (ContainerInterface $c): JwtService {
        return new JwtService($c->get('settings')['jwt']);
    },
];
