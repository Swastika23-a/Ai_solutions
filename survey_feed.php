<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');
try{
  $pdo = db();
  $rows = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m-%d %H:%i') AS created_at, name, rating, comments FROM survey_responses ORDER BY created_at DESC LIMIT 10")->fetchAll();
  echo json_encode($rows);
}catch(Throwable $e){ echo json_encode([]); }
