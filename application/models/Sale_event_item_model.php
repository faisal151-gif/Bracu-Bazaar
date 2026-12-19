<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sale_event_item_model extends Table_model
{
    protected const TABLE = 'sale_event_items';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Lost_found_model.php';
        Lost_found_model::ensureSchema($this->pdo);
    }
}
