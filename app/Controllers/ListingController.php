<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class ListingController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 1, 'title' => 'Item Listing Management', 'owner' => 'Faisal', 'model' => 'ListingModel', 'view' => 'listings']; }
}
