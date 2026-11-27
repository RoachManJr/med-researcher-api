<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AboutController extends BaseController
{
    public function about(Request $request, Response $response): Response
    {
        return $this->json($response, [
            'name'        => 'Ancient Mediterranean Archaeological Researchers API',
            'version'     => '1.0.0',
            'description' => 'Researchers, the sites they excavated, their publications and their institutions.',
            'auth'        => 'GET is public. POST/PUT/DELETE need a JWT: register with POST /account, then POST /token.',
            'resources'   => [
                'GET /researchers',
                'GET /researchers/{researcher_id}',
                'GET /researchers/{researcher_id}/sites',
                'GET /researchers/{researcher_id}/publications',
                'GET /researchers/{researcher_id}/institutions',
            ],
            'docs'        => 'See openapi.yaml for the full specification.',
        ]);
    }
}
