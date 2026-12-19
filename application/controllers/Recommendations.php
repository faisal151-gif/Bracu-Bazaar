<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Recommendations extends Feature_page_controller
{
    protected function feature(): array { return ['id' => 19, 'title' => 'Personalized Recommendations & Trending', 'owner' => 'Paul', 'model' => 'Recommendation_model', 'view' => 'recommendations']; }
}
