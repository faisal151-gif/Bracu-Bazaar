<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class PriceSuggestionController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 4, 'title' => 'Smart Price Suggestion', 'owner' => 'Faisal', 'model' => 'ListingModel', 'view' => 'price-suggestion']; }
}
