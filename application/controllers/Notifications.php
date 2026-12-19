<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Notifications extends Feature_page_controller
{
    protected function feature(): array { return ['id' => 20, 'title' => 'Notification Center', 'owner' => 'Paul', 'model' => 'Notification_model', 'view' => 'notifications']; }
}
