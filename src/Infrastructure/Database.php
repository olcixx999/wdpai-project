<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Core\Config;
use PDO;

/**
 * Owns the single PDO connection to PostgreSQL.
 * The connection opens lazily, on the first query, so pages that never touch
 * the database (e.g. a 404) do not pay for connecting.
 */
final class Database
{
    private ?PDO $connection = null;

    public function __construct(private readonly Config $config)
    {
    }

    public function connection(): PDO
    {
        return $this->connection ??= $this->connect();
    }

    private function connect(): PDO
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $this->config->get('DB_HOST'),
            $this->config->int('DB_PORT', 5432),
            $this->config->get('DB_NAME'),
        );

        return new PDO($dsn, $this->config->get('DB_USER'), $this->config->get('DB_PASSWORD'), [
            // Every SQL error becomes an exception instead of a silent "false".
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Rows come back as ['column' => value] arrays.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Real server-side prepared statements: values never get glued into the SQL text.
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
