<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\SiteModel;
use App\Models\ResearcherModel;

/** /researchers/{researcher_id}/sites — see NestedResourceController. */
final class ResearcherSitesController extends NestedResourceController
{
    public function __construct(SiteModel $model, ResearcherModel $researchers)
    {
        parent::__construct($model, $researchers);
    }
}
