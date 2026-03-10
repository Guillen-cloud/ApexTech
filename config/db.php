<?php
// ============================================================
// CONEXIÓN A LA BASE DE DATOS - APEX TECH
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'apextech');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;color:red;padding:20px;">
                <strong>Error de conexión:</strong> ' . $e->getMessage() . '
                </div>');
        }
    }
    return $pdo;
}
