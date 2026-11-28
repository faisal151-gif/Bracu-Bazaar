<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class OfferController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 6, 'title' => 'Offer & Bargaining System', 'owner' => 'Noushin', 'model' => 'OfferModel', 'view' => 'offers']; }
}
