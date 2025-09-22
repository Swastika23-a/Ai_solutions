<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');

$pdo = db();

$data = [
  'submissions' => 0,
  'events'      => 0,
  'interest'    => ['ai' => 0, 'proto' => 0, 'both' => 0],
  'surveyAvg'   => 0.0,
];

try {
    $data['submissions'] = (int)$pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
    $data['events']      = (int)$pdo->query("SELECT COUNT(*) FROM event_regs")->fetchColumn();

    $data['interest']['ai']    = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE interest='ai-assistant'")->fetchColumn();
    $data['interest']['proto'] = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE interest='prototyping'")->fetchColumn();
    $data['interest']['both']  = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE interest='both'")->fetchColumn();

    $avg = $pdo->query("SELECT ROUND(AVG(rating),2) FROM survey_responses")->fetchColumn();
    if ($avg !== false && $avg !== null) {
        $data['surveyAvg'] = (float)$avg;
    }
} catch (Throwable $e) {
    // You can log errors here if needed
}

echo json_encode($data);
