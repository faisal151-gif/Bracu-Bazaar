<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class AdminController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 18, 'title' => 'Admin Moderation Panel', 'owner' => 'Paul', 'model' => 'AdminLogModel', 'view' => 'admin']; }

    public function index(): void
    {
        $this->renderView('admin/dashboard', [
            'title' => 'Admin Data Dashboard',
            'tables' => $this->viewAllData(),
        ]);
    }

    public function viewAllData(): array
    {
        $this->requireAuth();
        $statement = $this->db->prepare('SELECT role FROM users WHERE id = :user_id LIMIT 1');
        $statement->execute(['user_id' => (int)$_SESSION['user_id']]);
        $user = $statement->fetch();

        if (!$user || $user['role'] !== 'admin') {
            http_response_code(403);
            $this->renderView('admin/dashboard', [
                'title' => 'Admin access required',
                'tables' => [],
                'accessDenied' => true,
            ]);
            exit;
        }

        $tableNames = $this->db->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
        $tables = [];
        foreach ($tableNames as $tableName) {
            $tableName = (string)$tableName;
            $quotedName = '`' . str_replace('`', '``', $tableName) . '`';
            $tables[$tableName] = $this->db
                ->query("SELECT * FROM {$quotedName}")
                ->fetchAll(\PDO::FETCH_ASSOC);
        }

        return $tables;
    }
}
