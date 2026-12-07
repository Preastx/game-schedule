<?php
// Połączenie z bazą danych przez PDO. Wszystkie zapytania używają parametrów,
// więc dane od użytkownika nigdy nie są wklejane bezpośrednio do SQL.

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db.host'),
            (int) config('db.port', 3306),
            config('db.name')
        );

        $pdo = new PDO($dsn, config('db.user'), config('db.password'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Ta sama strefa czasowa w PHP i w bazie.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }

    return $pdo;
}

/** Wykonuje zapytanie z parametrami i zwraca wynik. */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_one(string $sql, array $params = []): ?array
{
    $row = query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function fetch_all(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

/** Wykonuje kilka operacji jako jedną całość: albo wszystkie, albo żadna. */
function transaction(callable $callback): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
