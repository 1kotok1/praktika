<?php
// =============================================
// НАСТРОЙКИ ПОДКЛЮЧЕНИЯ К БАЗЕ ДАННЫХ (BEGET)
// Заполните данные из панели управления Beget
// =============================================
define('DB_HOST',    'localhost');
define('DB_NAME',    'j96122q0_baza');   // Пример: j123456_blog
define('DB_USER',    'j96122q0_baza'); // Пример: j123456_blog
define('DB_PASS',    'k2S72MAF*LYL');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $db = null;
    if ($db === null) {
        $dsn = 'mysql:host=' . DB_HOST
             . ';dbname=' . DB_NAME
             . ';charset=' . DB_CHARSET;
        $db = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $db;
}
