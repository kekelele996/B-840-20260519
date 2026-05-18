<?php
require_once __DIR__ . '/../index.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM words");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as mastered FROM words WHERE mastered = 1");
    $mastered = $stmt->fetch(PDO::FETCH_ASSOC)['mastered'];

    $stmt = $pdo->query("SELECT COUNT(*) as remaining FROM words WHERE mastered = 0");
    $remaining = $stmt->fetch(PDO::FETCH_ASSOC)['remaining'];

    $stmt = $pdo->query("SELECT COUNT(*) as total_sessions, SUM(total_words) as total_words_studied, SUM(correct_count) as total_correct FROM study_records");
    $studyStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalSessions = (int)($studyStats['total_sessions'] ?? 0);
    $totalWordsStudied = (int)($studyStats['total_words_studied'] ?? 0);
    $totalCorrect = (int)($studyStats['total_correct'] ?? 0);

    $stmt = $pdo->query("SELECT study_date FROM study_records ORDER BY study_date DESC");
    $allRecords = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $streak = 0;
    $longestStreak = 0;

    if (!empty($allRecords)) {
        $sortedDesc = $allRecords;
        $sortedAsc = array_reverse($sortedDesc);

        $today = date('Y-m-d');
        $checkDate = $today;
        foreach ($sortedDesc as $date) {
            if ($date === $checkDate) {
                $streak++;
                $checkDate = date('Y-m-d', strtotime("-1 day", strtotime($checkDate)));
            } elseif ($date < $checkDate) {
                break;
            }
        }

        $currentRun = 1;
        for ($i = 1; $i < count($sortedAsc); $i++) {
            $prev = date('Y-m-d', strtotime("+1 day", strtotime($sortedAsc[$i - 1])));
            if ($sortedAsc[$i] === $prev) {
                $currentRun++;
            } else {
                $longestStreak = max($longestStreak, $currentRun);
                $currentRun = 1;
            }
        }
        $longestStreak = max($longestStreak, $currentRun);
    }

    echo json_encode([
        "total" => (int)$total,
        "mastered" => (int)$mastered,
        "remaining" => (int)$remaining,
        "progress_percentage" => $total > 0 ? round(($mastered / $total) * 100, 1) : 0,
        "streak" => $streak,
        "longest_streak" => $longestStreak,
        "total_sessions" => $totalSessions,
        "total_words_studied" => $totalWordsStudied,
        "total_correct" => $totalCorrect,
        "overall_accuracy" => $totalWordsStudied > 0 ? round(($totalCorrect / $totalWordsStudied) * 100, 1) : 0
    ]);
}
