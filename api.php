<?php
header('Content-Type: application/json; charset=utf-8');

$env = file_exists('.env') ? parse_ini_file('.env') : array();

$dbHost = $env['DB_HOST'] ?? 'localhost';
$dbPort = $env['DB_PORT'] ?? '5432';
$dbName = $env['DB_NAME'] ?? 'graf_db';
$dbUser = $env['DB_USER'] ?? 'postgres';
$dbPass = $env['DB_PASS'] ?? '1234';

$dsn = "pgsql:host=$dbHost;port=$dbPort;dbname=$dbName;";
$pdo = null;

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ));

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS charts (
            id SERIAL PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            labels JSONB NOT NULL,
            values JSONB NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch (PDOException $e) {
    $pdo = null;
}

$input = json_decode(file_get_contents('php://input'), true);
$query = trim($input['query'] ?? '');

if ($query === '') {
    echo json_encode(array('error' => 'Введите название и данные графика'), JSON_UNESCAPED_UNICODE);
    exit;
}

$title  = $query;
$labels = array();
$values = array();

$dataPart = $query;
if (strpos($query, ':') !== false) {
    $parts = explode(':', $query, 2);
    $title = trim($parts[0]) ?: $query;
    $dataPart = trim($parts[1]);
}

if (preg_match_all('/([^,;=]+)=\s*(-?\d+(?:\.\d+)?)/u', $dataPart, $pairs, PREG_SET_ORDER)) {
    foreach ($pairs as $p) {
        $labels[] = trim($p[1]);
        $values[] = (float)$p[2];
    }
}

if (count($values) < 2) {
    $labels = array();
    $values = array();
    preg_match_all('/-?\d+(?:\.\d+)?/', $dataPart, $matches);
    if (count($matches[0]) >= 2) {
        $values = array_map('floatval', $matches[0]);
        foreach ($values as $i => $v) {
            $labels[] = 'Точка ' . ($i + 1);
        }
    }
}

if (count($values) < 2) {
    echo json_encode(array(
        'error' => 'Укажите минимум 2 числа! Пример: Поезда РЖД: Янв=120, Фев=145, Мар=180'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($pdo) {
    $stmt = $pdo->prepare("INSERT INTO charts (title, labels, values) VALUES (:t, :l, :v)");
    $stmt->execute(array(
        't' => $title,
        'l' => json_encode($labels, JSON_UNESCAPED_UNICODE),
        'v' => json_encode($values)
    ));
}

echo json_encode(array(
    'title'  => $title,
    'labels' => $labels,
    'values' => $values
), JSON_UNESCAPED_UNICODE);
