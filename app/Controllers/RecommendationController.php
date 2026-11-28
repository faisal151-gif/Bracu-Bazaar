<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class RecommendationController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 19, 'title' => 'Personalized Recommendations & Trending', 'owner' => 'Paul', 'model' => 'RecommendationModel', 'view' => 'recommendations']; }
}
