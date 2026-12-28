<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $connection = createDatabaseConnection();
    $connection->query('SELECT 1');

    http_response_code(200);
    echo json_encode(
        [
            'status' => 'ok',
            'database' => 'connected',
        ],
        JSON_THROW_ON_ERROR,
    );
} catch (Throwable $exception) {
    error_log($exception->getMessage());

    http_response_code(503);
    echo json_encode(
        [
            'status' => 'degraded',
            'database' => 'unavailable',
        ],
        JSON_THROW_ON_ERROR,
    );
}
