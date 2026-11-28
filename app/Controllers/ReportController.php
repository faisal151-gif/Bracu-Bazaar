<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class ReportController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 17, 'title' => 'Report & Flag System', 'owner' => 'Paul', 'model' => 'ReportModel', 'view' => 'reports']; }
}
