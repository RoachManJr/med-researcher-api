<?php

declare(strict_types=1);

namespace App\Models;

class InstitutionModel extends LinkedResourceModel
{
    public const TABLE = 'institutions';
    public const PK = 'institution_id';
    public const JOIN_TABLE = 'researcher_institution';
    public const LABEL = 'institution';
    public const ORDER_BY = 'l.start_year IS NULL, l.start_year, t.name';

    public const FIELDS = [
        'name'        => ['type' => 'string', 'max' => 200, 'required' => true],
        'type'        => ['type' => 'string', 'in' => ['university', 'museum', 'institute', 'school', 'other']],
        'city'        => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'country'     => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'website_url' => ['type' => 'url', 'max' => 500, 'nullable' => true],
    ];

    public const LINK_FIELDS = [
        'position'   => ['type' => 'string', 'max' => 150, 'nullable' => true],
        'start_year' => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
        'end_year'   => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
    ];
}
