<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class MeetupController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 8, 'title' => 'Campus Meetup Scheduler', 'owner' => 'Noushin', 'model' => 'MeetupModel', 'view' => 'meetups']; }
}
