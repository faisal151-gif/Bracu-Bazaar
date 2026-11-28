<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class SearchController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 3, 'title' => 'Advanced Search & Filtering', 'owner' => 'Faisal', 'model' => 'ListingModel', 'view' => 'search']; }
}
