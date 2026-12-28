<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$databaseName = getenv('DB_DATABASE') ?: 'app_db';

try {
    $connection = createDatabaseConnection();
    $connection->query('SELECT 1');

    $connectionStatus = 'Connected';
    $httpStatus = 200;
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $connectionStatus = 'Unavailable';
    $httpStatus = 503;
}

http_response_code($httpStatus);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Native PHP Docker Starter</title>
</head>
<body>
    <main>
        <h1>Native PHP Docker Starter</h1>
        <p>PHP-FPM is running behind Nginx.</p>
        <p>MySQL connection: <strong><?= htmlspecialchars($connectionStatus, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Database: <code><?= htmlspecialchars($databaseName, ENT_QUOTES, 'UTF-8') ?></code></p>
    </main>
</body>
</html>
