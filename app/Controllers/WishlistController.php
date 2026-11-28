<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class WishlistController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 5, 'title' => 'Wishlist & Price-Drop Alerts', 'owner' => 'Faisal', 'model' => 'WishlistModel', 'view' => 'wishlist']; }
}
