<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\HttpUnprocessableEntityException;
use App\Helpers\InputValidator;
use App\Helpers\Paginator;
use App\Models\ResearcherModel;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

final class ResearchersController extends BaseController
{
    private const FILTERS = ['name', 'specialization', 'nationality', 'active_in'];

    public function __construct(private readonly ResearcherModel $researchers)
    {
    }

    /**
     * GET /researchers
     * ?name=&specialization=&nationality=&active_in=&sort_by=&order=&page=&page_size=
     */
    public function list(Request $request, Response $response): Response
    {
        $query = $request->getQueryParams();
        $errors = [];

        $filters = [];
        foreach (self::FILTERS as $filter) {
            if (isset($query[$filter]) && is_string($query[$filter]) && trim($query[$filter]) !== '') {
                $filters[$filter] = trim($query[$filter]);
            }
        }
        if (isset($filters['active_in'])) {
            $year = filter_var($filters['active_in'], FILTER_VALIDATE_INT);
            if ($year === false) {
                $errors['active_in'][] = 'Must be an integer year.';
            } else {
                $filters['active_in'] = $year;
            }
        }

        $sortBy = $query['sort_by'] ?? 'last_name';
        if (!in_array($sortBy, ResearcherModel::SORTABLE, true)) {
            $errors['sort_by'][] = 'Must be one of: ' . implode(', ', ResearcherModel::SORTABLE) . '.';
        }

        $order = strtolower((string) ($query['order'] ?? 'asc'));
        if (!in_array($order, ['asc', 'desc'], true)) {
            $errors['order'][] = 'Must be asc or desc.';
        }

        $paginator = Paginator::fromQuery($query, $errors);

        if ($errors !== []) {
            throw new HttpUnprocessableEntityException($request, $errors, 'Invalid query parameters.');
        }

        [$rows, $total] = $this->researchers->findAll($filters, $sortBy, strtoupper($order), $paginator);

        return $this->json($response, [
            'meta' => $paginator->meta($total),
            'data' => array_map([$this, 'withLinks'], $rows),
        ]);
    }

    /** GET /researchers/{researcher_id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        return $this->json($response, $this->withLinks($this->findOr404($request, (int) $args['researcher_id'])));
    }

    /** POST /researchers */
    public function create(Request $request, Response $response): Response
    {
        $data = $this->body($request);
        $this->validate($request, $data, $data, true);

        $id = $this->researchers->create($data);
        $created = $this->researchers->findById($id);

        return $this->json($response, $this->withLinks($created), 201)
            ->withHeader('Location', "/researchers/$id");
    }

    /** PUT /researchers/{researcher_id} — updates only the fields sent. */
    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['researcher_id'];
        $existing = $this->findOr404($request, $id);

        $data = $this->body($request);
        if ($data === []) {
            throw new HttpUnprocessableEntityException($request, ['body' => ['Send at least one field to update.']]);
        }
        $this->validate($request, $data, array_merge($existing, $data), false);

        $this->researchers->update($id, $data);

        return $this->json($response, $this->withLinks($this->researchers->findById($id)));
    }

    /** DELETE /researchers/{researcher_id} — also removes their links (not the shared sites etc.). */
    public function delete(Request $request, Response $response, array $args): Response
    {
        if (!$this->researchers->delete((int) $args['researcher_id'])) {
            throw new HttpNotFoundException($request, 'Researcher not found.');
        }

        return $response->withStatus(204);
    }

    /**
     * @param array<string, mixed> $data   fields sent by the client
     * @param array<string, mixed> $merged record as it will look after saving
     */
    private function validate(Request $request, array $data, array $merged, bool $isCreate): void
    {
        $errors = InputValidator::validate($data, ResearcherModel::FIELDS, $isCreate);
        if ($errors === []) {
            InputValidator::checkRange($merged, 'birth_year', 'death_year', $errors);
            InputValidator::checkRange($merged, 'active_from', 'active_to', $errors);
        }
        if ($errors !== []) {
            throw new HttpUnprocessableEntityException($request, $errors);
        }
    }

    /** @return array<string, mixed> */
    private function findOr404(Request $request, int $id): array
    {
        $researcher = $this->researchers->findById($id);
        if ($researcher === null) {
            throw new HttpNotFoundException($request, 'Researcher not found.');
        }

        return $researcher;
    }

    /**
     * @param array<string, mixed> $researcher
     * @return array<string, mixed>
     */
    private function withLinks(array $researcher): array
    {
        $base = '/researchers/' . $researcher['researcher_id'];
        $researcher['_links'] = [
            'self'         => $base,
            'sites'        => "$base/sites",
            'publications' => "$base/publications",
            'institutions' => "$base/institutions",
        ];

        return $researcher;
    }
}
