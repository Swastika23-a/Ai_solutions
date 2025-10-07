<?php
require_once __DIR__ . '/db.php';

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$rating = (int)($_POST['rating'] ?? 0);
$rec = $_POST['would_recommend'] ?? '';
$comments = trim($_POST['comments'] ?? '');

if ($rating >= 1 && $rating <= 5 && in_array($rec, ['yes','no'], true)) {
    db()->exec("CREATE TABLE IF NOT EXISTS survey_responses (
      id INT AUTO_INCREMENT PRIMARY KEY,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      name VARCHAR(120) NULL,
      email VARCHAR(160) NULL,
      rating TINYINT UNSIGNED NOT NULL,
      would_recommend ENUM('yes','no') NOT NULL,
      comments TEXT NULL,
      INDEX idx_survey_created (created_at),
      INDEX idx_survey_rating (rating)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $st = db()->prepare("INSERT INTO survey_responses (name,email,rating,would_recommend,comments) VALUES (?,?,?,?,?)");
    $st->execute([$name ?: null, $email ?: null, $rating, $rec, $comments ?: null]);
    header('Location: feedback.html?ok=1');
    exit;
}
header('Location: feedback.html?err=1');
