<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base model for BRACU Bazaar.
 *
 * Extends CodeIgniter 3's CI_Model so every model can use CodeIgniter's
 * Query Builder ($this->db->get(), insert(), update(), delete(), etc.)
 * as well as parameterized PDO queries via $this->query().
 */
class MY_Model extends CI_Model
{
    /**
     * Underlying PDO connection managed by CodeIgniter's database library.
     *
     * @var PDO
     */
    protected $pdo;

    public function __construct()
    {
        parent::__construct();

        // Ensure PDO throws exceptions and returns associative arrays consistently.
        $this->pdo = $this->db->conn_id;
        if ($this->pdo instanceof PDO) {
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
    }

    /**
     * Run a prepared SQL query using CodeIgniter's active PDO connection.
     */
    protected function query(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }

    /**
     * Returns the last inserted auto-increment ID.
     */
    protected function lastInsertId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }
}

/**
 * Base class for models backed by a single database table.
 */
abstract class Table_model extends MY_Model
{
    protected const TABLE = '';

    /**
     * Example using CodeIgniter's Query Builder to fetch rows.
     */
    public function allRows(int $limit = 100): array
    {
        return $this->db->limit($limit)->get(static::TABLE)->result_array();
    }
}
