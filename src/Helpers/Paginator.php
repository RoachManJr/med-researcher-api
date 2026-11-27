<?php

declare(strict_types=1);

namespace App\Helpers;

/** Page/page_size handling and the "meta" block for collection responses. */
final class Paginator
{
    public const DEFAULT_PAGE_SIZE = 10;
    public const MAX_PAGE_SIZE = 100;

    public function __construct(
        public readonly int $page,
        public readonly int $pageSize,
    ) {
    }

    /**
     * @param array<string, mixed>    $query
     * @param array<string, string[]> $errors
     */
    public static function fromQuery(array $query, array &$errors): self
    {
        $page = $query['page'] ?? '1';
        $pageSize = $query['page_size'] ?? (string) self::DEFAULT_PAGE_SIZE;

        if (filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors['page'][] = 'Must be an integer >= 1.';
            $page = 1;
        }

        if (filter_var($pageSize, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_PAGE_SIZE]]) === false) {
            $errors['page_size'][] = 'Must be an integer between 1 and ' . self::MAX_PAGE_SIZE . '.';
            $pageSize = self::DEFAULT_PAGE_SIZE;
        }

        return new self((int) $page, (int) $pageSize);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->pageSize;
    }

    /** @return array<string, int> */
    public function meta(int $total): array
    {
        return [
            'page'        => $this->page,
            'page_size'   => $this->pageSize,
            'total'       => $total,
            'total_pages' => (int) ceil($total / $this->pageSize),
        ];
    }
}
