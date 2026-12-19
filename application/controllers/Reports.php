<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports extends Feature_page_controller
{
    protected function feature(): array { return ['id' => 17, 'title' => 'Report & Flag System', 'owner' => 'Paul', 'model' => 'Report_model', 'view' => 'reports']; }
}
