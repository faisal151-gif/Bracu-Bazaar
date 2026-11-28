<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class NotificationController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 20, 'title' => 'Notification Center', 'owner' => 'Paul', 'model' => 'NotificationModel', 'view' => 'notifications']; }
}
