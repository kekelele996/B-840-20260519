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
    $totalWords = (int)($data['total_words'] ?? 0);
    $correctCount = (int)($data['correct_count'] ?? 0);

    if ($totalWords <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid session data"]);
        exit;
    }

    $today = date('Y-m-d');

    $stmt = $pdo->prepare("INSERT INTO study_records (study_date, total_words, correct_count) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            total_words = total_words + VALUES(total_words),
            correct_count = correct_count + VALUES(correct_count)");
    $stmt->execute([$today, $totalWords, $correctCount]);

    $stmt = $pdo->prepare("SELECT study_date FROM study_records ORDER BY study_date DESC");
    $allRecords = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $streak = 0;
    if (!empty($allRecords)) {
        $dateIndex = 0;
        $currentDate = date('Y-m-d');

        $sortedDates = array_values(array_reverse($allRecords));

        while (true) {
            $targetDate = date('Y-m-d', strtotime("-$dateIndex days", strtotime($currentDate)));
            if (in_array($targetDate, $sortedDates)) {
                $streak++;
                $dateIndex++;
            } else {
                break;
            }
        }
    }

    echo json_encode([
        "success" => true,
        "streak" => $streak
    ]);
}
