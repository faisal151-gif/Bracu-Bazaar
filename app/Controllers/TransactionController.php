<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class TransactionController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 10, 'title' => 'Transaction History & Digital Receipts', 'owner' => 'Noushin', 'model' => 'TransactionModel', 'view' => 'transactions']; }
}
