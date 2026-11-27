<?php

declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AboutController;
use App\Controllers\ResearcherInstitutionsController;
use App\Controllers\ResearcherPublicationsController;
use App\Controllers\ResearcherSitesController;
use App\Controllers\ResearchersController;
use App\Middleware\JwtAuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return static function (App $app): void {
    $app->get('/', [AboutController::class, 'about']);

    // Authentication
    $app->post('/account', [AccountController::class, 'register']);
    $app->post('/token', [AccountController::class, 'login']);

    // Researchers + nested resources.
    // JwtAuthMiddleware lets GET requests through and protects POST/PUT/DELETE.
    $app->group('/researchers', function (RouteCollectorProxy $group): void {
        $group->get('', [ResearchersController::class, 'list']);
        $group->post('', [ResearchersController::class, 'create']);
        $group->get('/{researcher_id:[0-9]+}', [ResearchersController::class, 'show']);
        $group->put('/{researcher_id:[0-9]+}', [ResearchersController::class, 'update']);
        $group->delete('/{researcher_id:[0-9]+}', [ResearchersController::class, 'delete']);

        $nested = [
            'sites'        => ResearcherSitesController::class,
            'publications' => ResearcherPublicationsController::class,
            'institutions' => ResearcherInstitutionsController::class,
        ];

        foreach ($nested as $path => $controller) {
            $group->get("/{researcher_id:[0-9]+}/$path", [$controller, 'list']);
            $group->post("/{researcher_id:[0-9]+}/$path", [$controller, 'link']);
            $group->get("/{researcher_id:[0-9]+}/$path/{item_id:[0-9]+}", [$controller, 'show']);
            $group->put("/{researcher_id:[0-9]+}/$path/{item_id:[0-9]+}", [$controller, 'update']);
            $group->delete("/{researcher_id:[0-9]+}/$path/{item_id:[0-9]+}", [$controller, 'unlink']);
        }
    })->add(JwtAuthMiddleware::class);
};
