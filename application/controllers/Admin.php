<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin extends Feature_page_controller
{
    protected function feature(): array { return ['id' => 18, 'title' => 'Admin Moderation Panel', 'owner' => 'Paul', 'model' => 'Admin_log_model', 'view' => 'admin']; }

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
        $statement = $this->db->conn_id->prepare('SELECT role FROM users WHERE id = :user_id LIMIT 1');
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

        $tableNames = $this->db->conn_id->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
        $tables = [];
        foreach ($tableNames as $tableName) {
            $tableName = (string)$tableName;
            $quotedName = '`' . str_replace('`', '``', $tableName) . '`';
            $tables[$tableName] = $this->db->conn_id
                ->query("SELECT * FROM {$quotedName}")
                ->fetchAll(\PDO::FETCH_ASSOC);
        }

        return $tables;
    }
}
