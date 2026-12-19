<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| F20: optional e-mail notifications. Nothing is e-mailed while from_address is empty.
| Set these as environment variables (like the DB_* ones) instead of writing a
| password here, because this file is in the Git repository.
*/
$config['from_address'] = getenv('MAIL_FROM') ?: '';

$config['protocol']    = 'smtp';
$config['smtp_host']   = getenv('SMTP_HOST') ?: 'localhost';
$config['smtp_port']   = (int) (getenv('SMTP_PORT') ?: 25);
$config['smtp_user']   = getenv('SMTP_USER') ?: '';
$config['smtp_pass']   = getenv('SMTP_PASSWORD') ?: '';
$config['smtp_crypto'] = getenv('SMTP_CRYPTO') ?: '';
$config['charset']     = 'utf-8';
$config['newline']     = "\r\n";
$config['crlf']        = "\r\n";
