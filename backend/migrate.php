<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

$host = getenv('DB_HOST') ?: 'db';
$dbname = getenv('DB_NAME') ?: 'labelease';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: 'rootpassword';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed: " . $e->getMessage()]);
    exit;
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS study_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        study_date DATE NOT NULL,
        words_studied INT DEFAULT 0,
        words_correct INT DEFAULT 0,
        accuracy DECIMAL(5, 2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_study_date (study_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    echo json_encode(["success" => true, "message" => "Database migration completed successfully"]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Migration failed: " . $e->getMessage()]);
}
