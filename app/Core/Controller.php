<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

abstract class Controller
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->db = $db;
    }

    protected function requireAuth(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
    }

    protected function verifyCsrfToken(): bool
    {
        $expected = (string)($_SESSION['csrf_token'] ?? '');
        $provided = (string)($_POST['_csrf'] ?? '');
        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    protected function renderView(string $view, array $data = []): void
    {
        $path = dirname(__DIR__, 2) . '/views/' . $view . '.php';
        if (!is_file($path)) {
            throw new RuntimeException("View not found: {$view}");
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $data['csrfToken'] = $_SESSION['csrf_token'];
        extract($data, EXTR_SKIP);
        require dirname(__DIR__, 2) . '/views/layouts/header.php';
        require $path;
        require dirname(__DIR__, 2) . '/views/layouts/footer.php';
    }
}
