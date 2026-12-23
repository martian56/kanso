<?php

declare(strict_types=1);

namespace Kanso\Core;

use DateTimeImmutable;
use DateTimeZone;
use mysqli;
use mysqli_stmt;
use Throwable;

final class Database
{
    private mysqli $connection;
    private int $transactionDepth = 0;

    public function __construct(Config $config)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->connection = new mysqli(
            ($config->bool('DB_PERSISTENT', true) ? 'p:' : '') . $config->require('DB_HOST'),
            $config->require('DB_USER'),
            $config->get('DB_PASSWORD', ''),
            $config->require('DB_NAME'),
            $config->int('DB_PORT', 3306)
        );

        $this->connection->set_charset('utf8mb4');

        $offset = (new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get())))->format('P');
        $this->execute('SET time_zone = ?', [$offset]);
    }

    public function select(string $sql, array $params = []): array
    {
        if ($params === []) {
            $result = $this->connection->query($sql);
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();

            return $rows;
        }

        $statement = $this->run($sql, $params);
        $result = $statement->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $statement->close();

        return $rows;
    }

    public function first(string $sql, array $params = []): ?array
    {
        return $this->select($sql, $params)[0] ?? null;
    }

    public function scalar(string $sql, array $params = []): mixed
    {
        $row = $this->first($sql, $params);

        return $row === null ? null : reset($row);
    }

    public function execute(string $sql, array $params = []): int
    {
        $statement = $this->run($sql, $params);
        $affected = $statement->affected_rows;
        $statement->close();

        return $affected;
    }

    public function insert(string $sql, array $params = []): int
    {
        $statement = $this->run($sql, $params);
        $id = $statement->insert_id;
        $statement->close();

        return (int) $id;
    }

    public function transaction(callable $callback): mixed
    {
        if ($this->transactionDepth > 0) {
            $this->transactionDepth++;

            try {
                return $callback($this);
            } finally {
                $this->transactionDepth--;
            }
        }

        $this->connection->begin_transaction();
        $this->transactionDepth = 1;

        try {
            $result = $callback($this);
            $this->connection->commit();

            return $result;
        } catch (Throwable $exception) {
            $this->connection->rollback();

            throw $exception;
        } finally {
            $this->transactionDepth = 0;
        }
    }

    public function runScript(string $sql): void
    {
        $this->connection->multi_query($sql);

        do {
            if ($result = $this->connection->store_result()) {
                $result->free();
            }
        } while ($this->connection->more_results() && $this->connection->next_result());
    }

    public static function placeholders(int $count): string
    {
        return implode(', ', array_fill(0, max(1, $count), '?'));
    }

    private function run(string $sql, array $params): mysqli_stmt
    {
        $statement = $this->connection->prepare($sql);

        if ($params !== []) {
            $params = array_values($params);
            $types = '';

            foreach ($params as $index => $value) {
                if (is_bool($value)) {
                    $params[$index] = (int) $value;
                    $types .= 'i';
                } elseif (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }

            $statement->bind_param($types, ...$params);
        }

        $statement->execute();

        return $statement;
    }
}
