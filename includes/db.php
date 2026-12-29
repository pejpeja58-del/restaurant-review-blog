<?php
function config(string $key, string $default = ''): string
{
    static $settings = null;

    if ($settings === null) {
        $file = APP_ROOT . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Mungon skedari config.php. Kopjo config.example.php si config.php dhe plotëso vlerat.');
        }
        $settings = require $file;
    }

    return (string) ($settings[$key] ?? $default);
}

// A punon faqja në hosting me databazë të menaxhuar (p.sh. Wasmer)?
function is_hosted(): bool
{
    return config('hosted') === '1';
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db_host'),
            (int) config('db_port', '3306'),
            config('db_name')
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        if (is_hosted()) {
            // Wasmer përdor certifikatë private: lidhja kodohet, por certifikata nuk verifikohet.
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            $options[PDO::MYSQL_ATTR_SSL_CIPHER] = 'DEFAULT';
        }

        try {
            $pdo = new PDO($dsn, config('db_user'), config('db_pass'), $options);
        } catch (PDOException $error) {
            error_log('Lidhja me databazën dështoi: ' . $error->getMessage());
            http_response_code(500);
            exit(is_hosted()
                ? 'Faqja nuk arrin databazën për momentin. Provo përsëri pas pak.'
                : 'Nuk u arrit lidhja me databazën. Kontrollo vlerat te config.php dhe a është importuar database.sql.');
        }
    }

    return $pdo;
}

// Të gjitha pyetjet kalojnë nga prepared statements; vlerat nuk futen kurrë direkt në SQL.
function db_run(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement;
}

function db_all(string $sql, array $params = []): array
{
    return db_run($sql, $params)->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    return db_run($sql, $params)->fetch() ?: null;
}

function db_value(string $sql, array $params = [])
{
    return db_run($sql, $params)->fetchColumn();
}

// Tabelat ndihmëse (sesionet, provat e hyrjes, linku i adminit) krijohen vetë herën e parë që duhen,
// që faqja online të mos kërkojë instalim të ri pas një përditësimi.
function with_table(callable $query, callable $create)
{
    try {
        return $query();
    } catch (PDOException $error) {
        if ($error->getCode() !== '42S02') {
            throw $error;
        }
        $create();

        return $query();
    }
}

// Mesatarja dhe numri i vlerësimeve llogariten automatikisht, vetëm nga vlerësimet e miratuara.
// Përdoret pas "FROM restaurants r".
const APPROVED_STATS_JOIN = "LEFT JOIN (
        SELECT restaurant_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
        FROM reviews
        WHERE status = 'approved'
        GROUP BY restaurant_id
    ) s ON s.restaurant_id = r.id";
