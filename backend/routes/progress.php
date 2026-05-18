<?php
require_once __DIR__ . '/../index.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM words");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as mastered FROM words WHERE mastered = 1");
    $mastered = $stmt->fetch(PDO::FETCH_ASSOC)['mastered'];

    $stmt = $pdo->query("SELECT COUNT(*) as remaining FROM words WHERE mastered = 0");
    $remaining = $stmt->fetch(PDO::FETCH_ASSOC)['remaining'];

    $streak = 0;
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    $stmt = $pdo->query("SELECT study_date FROM study_records ORDER BY study_date DESC");
    $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($dates)) {
        $checkDate = in_array($today, $dates) ? $today : (in_array($yesterday, $dates) ? $yesterday : null);

        if ($checkDate) {
            $streak = 1;
            $current = $checkDate;
            while (true) {
                $prev = date('Y-m-d', strtotime($current . ' -1 day'));
                if (in_array($prev, $dates)) {
                    $streak++;
                    $current = $prev;
                } else {
                    break;
                }
            }
        }
    }

    echo json_encode([
        "total" => (int)$total,
        "mastered" => (int)$mastered,
        "remaining" => (int)$remaining,
        "progress_percentage" => $total > 0 ? round(($mastered / $total) * 100, 1) : 0,
        "streak" => $streak
    ]);
}
