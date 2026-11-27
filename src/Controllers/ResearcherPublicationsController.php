<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PublicationModel;
use App\Models\ResearcherModel;

/** /researchers/{researcher_id}/publications — see NestedResourceController. */
final class ResearcherPublicationsController extends NestedResourceController
{
    public function __construct(PublicationModel $model, ResearcherModel $researchers)
    {
        parent::__construct($model, $researchers);
    }
}
