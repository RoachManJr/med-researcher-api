<?php

declare(strict_types=1);

namespace App\Models;

class PublicationModel extends LinkedResourceModel
{
    public const TABLE = 'publications';
    public const PK = 'publication_id';
    public const JOIN_TABLE = 'researcher_publication';
    public const LABEL = 'publication';
    public const ORDER_BY = 't.year IS NULL, t.year, t.title';

    public const FIELDS = [
        'title' => ['type' => 'string', 'max' => 300, 'required' => true],
        'year'  => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
        'type'  => ['type' => 'string', 'in' => ['book', 'article', 'report', 'other']],
        'venue' => ['type' => 'string', 'max' => 200, 'nullable' => true],
        'url'   => ['type' => 'url', 'max' => 500, 'nullable' => true],
    ];

    public const LINK_FIELDS = [
        'author_order' => ['type' => 'int', 'min' => 1, 'max' => 255, 'nullable' => true],
    ];
}
