<?php

declare(strict_types=1);

namespace App\Repository;

use App\Infrastructure\Database;
use PDO;

/**
 * Shared base for repositories that read PostgreSQL through PDO.
 * Every query goes through prepare() + execute() with bound values, never string-built SQL.
 */
abstract class PdoRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    protected function pdo(): PDO
    {
        return $this->database->connection();
    }

    /**
     * @param array<string, scalar|null> $params
     * @return list<array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->pdo()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /**
     * Turns user search text into an ILIKE pattern "%text%".
     * % and _ typed by the user are escaped, so they are searched for literally
     * instead of acting as wildcards.
     */
    protected static function containsPattern(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }
}
