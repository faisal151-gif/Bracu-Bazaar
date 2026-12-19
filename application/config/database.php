<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| DATABASE CONNECTIVITY SETTINGS (CodeIgniter 3 + PDO MySQL)
| -------------------------------------------------------------------
| Uses XAMPP's default MySQL credentials unless overridden with
| DB_HOST, DB_NAME, DB_USER, or DB_PASSWORD environment variables.
*/
$active_group = 'default';
$query_builder = TRUE;

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbName = getenv('DB_NAME') ?: 'bracu_bazaar';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASSWORD') ?: '';

$db['default'] = array(
	'dsn'          => "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
	'hostname'     => $dbHost,
	'username'     => $dbUser,
	'password'     => $dbPass,
	'database'     => $dbName,
	'dbdriver'     => 'pdo',
	'subdriver'    => 'mysql',
	'dbprefix'     => '',
	'pconnect'     => FALSE,
	'db_debug'     => (ENVIRONMENT !== 'production'),
	'cache_on'     => FALSE,
	'cachedir'     => '',
	'char_set'     => 'utf8mb4',
	'dbcollat'     => 'utf8mb4_unicode_ci',
	'swap_pre'     => '',
	'encrypt'      => FALSE,
	'compress'     => FALSE,
	'stricton'     => FALSE,
	'failover'     => array(),
	'save_queries' => TRUE
);
