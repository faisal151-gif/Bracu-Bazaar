<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class WantedController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 9, 'title' => 'Wanted Item Board', 'owner' => 'Noushin', 'model' => 'WantedItemModel', 'view' => 'wanted']; }
}
