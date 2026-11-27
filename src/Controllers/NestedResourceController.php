<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\HttpConflictException;
use App\Exceptions\HttpUnprocessableEntityException;
use App\Helpers\InputValidator;
use App\Models\LinkedResourceModel;
use App\Models\ResearcherModel;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Throwable;

/**
 * Shared logic for /researchers/{researcher_id}/{sites|publications|institutions}.
 *
 * POST   links an existing row (send its id) or creates a new row and links it.
 * PUT    updates the link fields and/or the shared row's fields.
 * DELETE removes only the link — the shared row stays for other researchers.
 */
abstract class NestedResourceController extends BaseController
{
    public function __construct(
        protected readonly LinkedResourceModel $model,
        protected readonly ResearcherModel $researchers,
    ) {
    }

    /** GET /researchers/{researcher_id}/{resource} */
    public function list(Request $request, Response $response, array $args): Response
    {
        $researcherId = $this->researcherOr404($request, $args);

        $rows = $this->model->findForResearcher($researcherId);

        return $this->json($response, [
            'meta' => ['researcher_id' => $researcherId, 'total' => count($rows)],
            'data' => $rows,
        ]);
    }

    /** GET /researchers/{researcher_id}/{resource}/{item_id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        $researcherId = $this->researcherOr404($request, $args);

        return $this->json($response, $this->linkOr404($request, $researcherId, (int) $args['item_id']));
    }

    /** POST /researchers/{researcher_id}/{resource} */
    public function link(Request $request, Response $response, array $args): Response
    {
        $researcherId = $this->researcherOr404($request, $args);
        $data = $this->body($request);
        $model = $this->model;
        $pk = $model::PK;
        $label = $model::LABEL;

        if (array_key_exists($pk, $data)) {
            // Link an existing shared row: only its id + link fields are allowed.
            $spec = [$pk => ['type' => 'int', 'min' => 1, 'required' => true]] + $model::LINK_FIELDS;
            $this->validate($request, $data, $spec, $data, true);

            $itemId = $data[$pk];
            if (!$model->exists($itemId)) {
                throw new HttpUnprocessableEntityException($request, [$pk => ["No $label with this id exists."]]);
            }
            if ($model->linkExists($researcherId, $itemId)) {
                throw new HttpConflictException($request, ucfirst($label) . ' is already linked to this researcher.');
            }

            $model->createLink($researcherId, $itemId, $data);
        } else {
            // Create a new shared row and link it in one transaction.
            $this->validate($request, $data, $model::FIELDS + $model::LINK_FIELDS, $data, true);

            $model->beginTransaction();
            try {
                $itemId = $model->createResource($data);
                $model->createLink($researcherId, $itemId, $data);
                $model->commit();
            } catch (Throwable $e) {
                $model->rollBack();
                throw $this->translateDuplicate($request, $e);
            }
        }

        $created = $model->findLink($researcherId, $itemId);
        $path = $this->resourcePath();

        return $this->json($response, $created, 201)
            ->withHeader('Location', "/researchers/$researcherId/$path/$itemId");
    }

    /**
     * PUT /researchers/{researcher_id}/{resource}/{item_id}
     * Link fields only affect this researcher; shared fields affect everyone linked.
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $researcherId = $this->researcherOr404($request, $args);
        $itemId = (int) $args['item_id'];
        $existing = $this->linkOr404($request, $researcherId, $itemId);
        $model = $this->model;

        $data = $this->body($request);
        if ($data === []) {
            throw new HttpUnprocessableEntityException($request, ['body' => ['Send at least one field to update.']]);
        }
        $this->validate($request, $data, $model::FIELDS + $model::LINK_FIELDS, array_merge($existing, $data), false);

        $model->beginTransaction();
        try {
            $model->updateResource($itemId, $data);
            $model->updateLink($researcherId, $itemId, $data);
            $model->commit();
        } catch (Throwable $e) {
            $model->rollBack();
            throw $this->translateDuplicate($request, $e);
        }

        return $this->json($response, $model->findLink($researcherId, $itemId));
    }

    /** DELETE /researchers/{researcher_id}/{resource}/{item_id} — unlink only. */
    public function unlink(Request $request, Response $response, array $args): Response
    {
        $researcherId = $this->researcherOr404($request, $args);

        if (!$this->model->deleteLink($researcherId, (int) $args['item_id'])) {
            throw new HttpNotFoundException($request, ucfirst($this->model::LABEL) . ' is not linked to this researcher.');
        }

        return $response->withStatus(204);
    }

    private function researcherOr404(Request $request, array $args): int
    {
        $id = (int) $args['researcher_id'];
        if (!$this->researchers->exists($id)) {
            throw new HttpNotFoundException($request, 'Researcher not found.');
        }

        return $id;
    }

    /** @return array<string, mixed> */
    private function linkOr404(Request $request, int $researcherId, int $itemId): array
    {
        $row = $this->model->findLink($researcherId, $itemId);
        if ($row === null) {
            throw new HttpNotFoundException($request, ucfirst($this->model::LABEL) . ' is not linked to this researcher.');
        }

        return $row;
    }

    /**
     * @param array<string, mixed>                $data
     * @param array<string, array<string, mixed>> $spec
     * @param array<string, mixed>                $merged
     */
    private function validate(Request $request, array $data, array $spec, array $merged, bool $isCreate): void
    {
        $errors = InputValidator::validate($data, $spec, $isCreate);
        if ($errors === []) {
            InputValidator::checkRange($merged, 'start_year', 'end_year', $errors);
        }
        if ($errors !== []) {
            throw new HttpUnprocessableEntityException($request, $errors);
        }
    }

    /** Turns a unique-key violation (e.g. duplicate site name) into a 409. */
    private function translateDuplicate(Request $request, Throwable $e): Throwable
    {
        if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
            $label = $this->model::LABEL;
            $pk = $this->model::PK;
            $article = in_array($label[0], ['a', 'e', 'i', 'o', 'u'], true) ? 'An' : 'A';

            return new HttpConflictException(
                $request,
                "$article $label with this name already exists. Link it instead by sending its $pk."
            );
        }

        return $e;
    }

    private function resourcePath(): string
    {
        return $this->model::TABLE;
    }
}
