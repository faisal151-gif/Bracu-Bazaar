<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reviews extends Feature_page_controller
{
    protected function feature(): array { return ['id' => 16, 'title' => 'Ratings & Seller Reputation', 'owner' => 'Paul', 'model' => 'Review_model', 'view' => 'reviews']; }
}
