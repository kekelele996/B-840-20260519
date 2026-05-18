<?php
require_once __DIR__ . '/../index.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM words");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as mastered FROM words WHERE mastered = 1");
    $mastered = $stmt->fetch(PDO::FETCH_ASSOC)['mastered'];

    $stmt = $pdo->query("SELECT COUNT(*) as remaining FROM words WHERE mastered = 0");
    $remaining = $stmt->fetch(PDO::FETCH_ASSOC)['remaining'];

    $streak = calculateStreak($pdo);

    $stmt = $pdo->query("SELECT SUM(words_studied) as total_studied, SUM(words_correct) as total_correct FROM study_records");
    $studyStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalStudied = (int)($studyStats['total_studied'] ?? 0);
    $totalCorrect = (int)($studyStats['total_correct'] ?? 0);
    $overallAccuracy = $totalStudied > 0 ? round(($totalCorrect / $totalStudied) * 100, 1) : 0;

    echo json_encode([
        "total" => (int)$total,
        "mastered" => (int)$mastered,
        "remaining" => (int)$remaining,
        "progress_percentage" => $total > 0 ? round(($mastered / $total) * 100, 1) : 0,
        "streak" => $streak,
        "total_studied" => $totalStudied,
        "total_correct" => $totalCorrect,
        "overall_accuracy" => $overallAccuracy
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
