<?php
require_once __DIR__ . '/../index.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $limit = (int)($_GET['limit'] ?? 10);
    if ($limit < 1) $limit = 10;
    if ($limit > 100) $limit = 100;

    $stmt = $pdo->query("SELECT id, word, definition, example FROM words WHERE mastered = 0 ORDER BY RAND() LIMIT $limit");
    $words = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($words)) {
        $stmt = $pdo->query("SELECT id, word, definition, example FROM words ORDER BY RAND() LIMIT $limit");
        $words = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode($words);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $correct = (int)($data['correct_count'] ?? 0);
    $total = (int)($data['total_count'] ?? 0);

    if ($total < 1) {
        http_response_code(400);
        echo json_encode(["error" => "total_count must be at least 1"]);
        exit;
    }

    $today = date('Y-m-d');

    $stmt = $pdo->prepare("SELECT id, correct_count, total_count FROM study_records WHERE study_date = ?");
    $stmt->execute([$today]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $newCorrect = $existing['correct_count'] + $correct;
        $newTotal = $existing['total_count'] + $total;
        $stmt = $pdo->prepare("UPDATE study_records SET correct_count = ?, total_count = ? WHERE id = ?");
        $stmt->execute([$newCorrect, $newTotal, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO study_records (study_date, correct_count, total_count) VALUES (?, ?, ?)");
        $stmt->execute([$today, $correct, $total]);
    }

    echo json_encode(["success" => true]);
}
