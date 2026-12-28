<?php

declare(strict_types=1);

/**
 * Create a PDO connection to the MySQL service using environment variables.
 *
 * Kept outside php/public/ so it is never served directly by Nginx.
 */
function createDatabaseConnection(): PDO
{
    $host = getenv('DB_HOST') ?: 'mysql';
    $port = getenv('DB_PORT') ?: '3306';
    $database = getenv('DB_DATABASE') ?: 'app_db';
    $username = getenv('DB_USERNAME') ?: 'app_user';
    $password = getenv('DB_PASSWORD') ?: '';

    return new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ],
    );
}
