<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class ReviewController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 16, 'title' => 'Ratings & Seller Reputation', 'owner' => 'Paul', 'model' => 'ReviewModel', 'view' => 'reviews']; }
}
