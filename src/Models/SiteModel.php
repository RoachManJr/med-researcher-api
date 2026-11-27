<?php

declare(strict_types=1);

namespace App\Models;

class SiteModel extends LinkedResourceModel
{
    public const TABLE = 'sites';
    public const PK = 'site_id';
    public const JOIN_TABLE = 'researcher_site';
    public const LABEL = 'site';
    public const ORDER_BY = 'l.start_year IS NULL, l.start_year, t.name';
    protected const FLOAT_FIELDS = ['latitude', 'longitude'];

    public const FIELDS = [
        'name'           => ['type' => 'string', 'max' => 150, 'required' => true],
        'modern_country' => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'region'         => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'civilization'   => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'period'         => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'latitude'       => ['type' => 'float', 'min' => -90, 'max' => 90, 'nullable' => true],
        'longitude'      => ['type' => 'float', 'min' => -180, 'max' => 180, 'nullable' => true],
        'description'    => ['type' => 'string', 'max' => 5000, 'nullable' => true],
    ];

    public const LINK_FIELDS = [
        'role'       => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'start_year' => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
        'end_year'   => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
    ];
}
