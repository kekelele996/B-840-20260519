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
    $input = json_decode(file_get_contents('php://input'), true);
    $wordsStudied = (int)($input['words_studied'] ?? 0);
    $wordsCorrect = (int)($input['words_correct'] ?? 0);

    if ($wordsStudied <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid study data"]);
        exit;
    }

    $accuracy = $wordsStudied > 0 ? round(($wordsCorrect / $wordsStudied) * 100, 2) : 0;
    $today = date('Y-m-d');

    $stmt = $pdo->prepare("SELECT id, words_studied, words_correct FROM study_records WHERE study_date = ?");
    $stmt->execute([$today]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $totalStudied = $existing['words_studied'] + $wordsStudied;
        $totalCorrect = $existing['words_correct'] + $wordsCorrect;
        $newAccuracy = $totalStudied > 0 ? round(($totalCorrect / $totalStudied) * 100, 2) : 0;

        $stmt = $pdo->prepare("UPDATE study_records SET words_studied = ?, words_correct = ?, accuracy = ? WHERE id = ?");
        $stmt->execute([$totalStudied, $totalCorrect, $newAccuracy, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO study_records (study_date, words_studied, words_correct, accuracy) VALUES (?, ?, ?, ?)");
        $stmt->execute([$today, $wordsStudied, $wordsCorrect, $accuracy]);
    }

    $streak = calculateStreak($pdo);

    echo json_encode([
        "success" => true,
        "streak" => $streak,
        "accuracy" => $accuracy
    ]);
}

function calculateStreak($pdo) {
    $stmt = $pdo->query("SELECT study_date FROM study_records ORDER BY study_date DESC");
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($records)) {
        return 0;
    }

    $recordDates = [];
    foreach ($records as $record) {
        $recordDates[] = $record['study_date'];
    }

    $streak = 0;
    $today = new DateTime();
    $yesterday = clone $today;
    $yesterday->modify('-1 day');

    $startDate = null;
    if (in_array($today->format('Y-m-d'), $recordDates)) {
        $startDate = clone $today;
    } elseif (in_array($yesterday->format('Y-m-d'), $recordDates)) {
        $startDate = clone $yesterday;
    }

    if ($startDate === null) {
        return 0;
    }

    $checkDate = clone $startDate;
    while (in_array($checkDate->format('Y-m-d'), $recordDates)) {
        $streak++;
        $checkDate->modify('-1 day');
    }

    return $streak;
}
