<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');

$pdo = db();

// helper: check column
function hasCol(PDO $pdo, string $table, string $col): bool {
  $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE :c");
  $st->execute([':c'=>$col]);
  return (bool)$st->fetch();
}
$hasService = hasCol($pdo,'submissions','service');

// totals
$submissions = (int)$pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$events      = (int)$pdo->query("SELECT COUNT(*) FROM event_regs")->fetchColumn();

// KPI legacy-compatible
if ($hasService) {
  $kpi_assistant = (int)$pdo->query("
    SELECT COUNT(*) FROM submissions
    WHERE service='ai-virtual-assistant' OR interest IN ('ai-assistant','both')
  ")->fetchColumn();
  $kpi_prototyping = (int)$pdo->query("
    SELECT COUNT(*) FROM submissions
    WHERE service='rapid-prototyping' OR interest IN ('prototyping','both')
  ")->fetchColumn();
} else {
  $kpi_assistant   = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE interest IN ('ai-assistant','both')")->fetchColumn();
  $kpi_prototyping = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE interest IN ('prototyping','both')")->fetchColumn();
}

// service counts
$services = [
  'ai-virtual-assistant'=>0, 'rapid-prototyping'=>0, 'custom-chatbot'=>0,
  'ai-demo-sessions'=>0, 'workshops-training'=>0, 'consulting-integration'=>0,
];

if ($hasService) {
  $rows = $pdo->query("SELECT service, COUNT(*) c FROM submissions WHERE service IS NOT NULL AND service<>'' GROUP BY service")->fetchAll(PDO::FETCH_KEY_PAIR);
  foreach ($rows as $k=>$c) if (isset($services[$k])) $services[$k]+= (int)$c;

  $legacy = $pdo->query("
    SELECT interest, COUNT(*) c FROM submissions
    WHERE (service IS NULL OR service='') AND interest IS NOT NULL AND interest<>''
    GROUP BY interest
  ")->fetchAll(PDO::FETCH_KEY_PAIR);
} else {
  $legacy = $pdo->query("SELECT interest, COUNT(*) c FROM submissions WHERE interest IS NOT NULL AND interest<>'' GROUP BY interest")->fetchAll(PDO::FETCH_KEY_PAIR);
}
$map = ['ai-assistant'=>'ai-virtual-assistant','prototyping'=>'rapid-prototyping','both'=>'both'];
foreach ($legacy as $interest=>$c) {
  $c=(int)$c; if(!isset($map[$interest])) continue;
  $t=$map[$interest];
  if($t==='both'){ $services['ai-virtual-assistant']+=$c; $services['rapid-prototyping']+=$c; }
  else { $services[$t]+=$c; }
}

// survey avg
$surveyAvg = null;
try {
  $v = $pdo->query("SELECT ROUND(AVG(rating),2) FROM survey_responses")->fetchColumn();
  if ($v !== false && $v !== null) $surveyAvg = (float)$v;
} catch(Throwable $e){}

// latest submissions
$cols = "id,created_at,name,email,phone,company,country,join_events";
if ($hasService) $cols .= ",service";
if (hasCol($pdo,'submissions','interest')) $cols .= ",interest";
$latest = $pdo->query("SELECT $cols FROM submissions ORDER BY created_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);

// display service
foreach ($latest as &$r) {
  $r['service_display'] =
    (!empty($r['service'])) ? $r['service'] :
    ((!empty($r['interest']) && $r['interest']==='ai-assistant') ? 'ai-virtual-assistant' :
     (!empty($r['interest']) && $r['interest']==='prototyping' ? 'rapid-prototyping' :
      (!empty($r['interest']) && $r['interest']==='both' ? 'ai-virtual-assistant / rapid-prototyping' : ($r['interest']??''))));
}
unset($r);

echo json_encode([
  'submissions'=>$submissions,
  'events'=>$events,
  'kpi_assistant'=>$kpi_assistant,
  'kpi_prototyping'=>$kpi_prototyping,
  'services'=>$services,
  'surveyAvg'=>$surveyAvg,
  'latest'=>$latest
]);
