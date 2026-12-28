<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $c = $GLOBALS['config'];
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $c['db_host'], $c['db_port'], $c['db_name']);
        $pdo = new PDO($dsn, $c['db_user'], $c['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Database timestamps use UTC; presentation converts to Vietnamese time.
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}

function one(string $sql, array $params = []): ?array
{
    $query = db()->prepare($sql);
    $query->execute($params);
    $row = $query->fetch();
    return $row === false ? null : $row;
}

function run(string $sql, array $params = []): PDOStatement
{
    $query = db()->prepare($sql);
    $query->execute($params);
    return $query;
}

function audit(int $actor, int $target, string $action): void
{
    run('INSERT INTO user_audit_logs (actor_id, target_id, action) VALUES (?, ?, ?)', [$actor, $target, $action]);
}

function transaction(callable $operation)
{
    db()->beginTransaction();
    try {
        $result = $operation();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $error;
    }
}
