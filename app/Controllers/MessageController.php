<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class MessageController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 7, 'title' => 'Buyer-Seller Messaging', 'owner' => 'Noushin', 'model' => 'MessageModel', 'view' => 'chat']; }
}
