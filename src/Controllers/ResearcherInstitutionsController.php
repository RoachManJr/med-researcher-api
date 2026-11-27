<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\InstitutionModel;
use App\Models\ResearcherModel;

/** /researchers/{researcher_id}/institutions — see NestedResourceController. */
final class ResearcherInstitutionsController extends NestedResourceController
{
    public function __construct(InstitutionModel $model, ResearcherModel $researchers)
    {
        parent::__construct($model, $researchers);
    }
}
