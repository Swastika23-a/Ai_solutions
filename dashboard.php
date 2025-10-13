<?php
// dashboard.php — AI-Solutions Admin
declare(strict_types=1);

require_once __DIR__ . '/guard.php'; // redirects to login if not authenticated
require_once __DIR__ . '/db.php';

$pdo = db();

/* ---------- tiny HTML-escape helper (fixes strict types) ---------- */
function h($v): string {
  return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/* ------------ helpers ------------ */
function column_exists(PDO $pdo, string $table, string $column): bool {
  try {
    $sql = "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = :t
              AND COLUMN_NAME = :c";
    $st = $pdo->prepare($sql);
    $st->execute([':t' => $table, ':c' => $column]);
    return (bool)$st->fetchColumn();
  } catch (Throwable $e) {
    return false;
  }
}

$hasService = column_exists($pdo, 'submissions', 'service');

/* ------------ KPIs ------------ */
$kpis = [
  'submissions' => (int)$pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn(),
  'events'      => (int)$pdo->query("SELECT COUNT(*) FROM event_regs")->fetchColumn(),
];

if ($hasService) {
  $kpis['assistant'] = (int)$pdo->query("
    SELECT COUNT(*) FROM submissions
    WHERE service = 'ai-virtual-assistant' OR interest IN ('ai-assistant','both')
  ")->fetchColumn();
  $kpis['proto'] = (int)$pdo->query("
    SELECT COUNT(*) FROM submissions
    WHERE service = 'rapid-prototyping' OR interest IN ('prototyping','both')
  ")->fetchColumn();
} else {
  $kpis['assistant'] = (int)$pdo->query("
    SELECT COUNT(*) FROM submissions WHERE interest IN ('ai-assistant','both')
  ")->fetchColumn();
  $kpis['proto'] = (int)$pdo->query("
    SELECT COUNT(*) FROM submissions WHERE interest IN ('prototyping','both')
  ")->fetchColumn();
}

/* ------------ Survey avg (optional) ------------ */
$avgRating = null;
try {
  $v = $pdo->query("SELECT ROUND(AVG(rating),2) FROM survey_responses")->fetchColumn();
  if ($v !== false && $v !== null) $avgRating = (float)$v;
} catch (Throwable $e) { /* ignore if table not present */ }

/* ------------ Services breakdown (bar chart) ------------ */
$serviceKeys = [
  'ai-virtual-assistant',
  'rapid-prototyping',
  'custom-chatbot',
  'ai-demo-sessions',
  'workshops-training',
  'consulting-integration',
];
$counts = array_fill_keys($serviceKeys, 0);

// Count by new `service` column
if ($hasService) {
  $rows = $pdo->query("
    SELECT service, COUNT(*) AS c
    FROM submissions
    WHERE service IS NOT NULL AND service <> ''
    GROUP BY service
  ")->fetchAll(PDO::FETCH_KEY_PAIR);
  foreach ($rows as $svc => $c) {
    if (isset($counts[$svc])) $counts[$svc] += (int)$c;
  }

  // Add legacy rows that lack service
  $legacy = $pdo->query("
    SELECT interest, COUNT(*) AS c
    FROM submissions
    WHERE (service IS NULL OR service = '')
      AND interest IS NOT NULL AND interest <> ''
    GROUP BY interest
  ")->fetchAll(PDO::FETCH_KEY_PAIR);
} else {
  // Only legacy schema present
  $legacy = $pdo->query("
    SELECT interest, COUNT(*) AS c
    FROM submissions
    WHERE interest IS NOT NULL AND interest <> ''
    GROUP BY interest
  ")->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Map legacy interest -> service buckets
$mapLegacy = [
  'ai-assistant' => 'ai-virtual-assistant',
  'prototyping'  => 'rapid-prototyping',
  'both'         => 'both', // increment both buckets
];
foreach ($legacy as $interest => $c) {
  $c = (int)$c;
  if (!isset($mapLegacy[$interest])) continue;
  $t = $mapLegacy[$interest];
  if ($t === 'both') {
    $counts['ai-virtual-assistant'] += $c;
    $counts['rapid-prototyping']    += $c;
  } else {
    $counts[$t] += $c;
  }
}

// Labels & series for Chart.js (pretty names)
$serviceLabels = [
  'AI Virtual Assistant',
  'Rapid Prototyping',
  'Custom Chatbot',
  'AI Demo Sessions',
  'Workshops & Training',
  'Consulting & Integration',
];

$serviceData = [
  $counts['ai-virtual-assistant'],
  $counts['rapid-prototyping'],
  $counts['custom-chatbot'],
  $counts['ai-demo-sessions'],
  $counts['workshops-training'],
  $counts['consulting-integration'],
];

/* ------------ Tables ------------ */
$cols = "id, created_at, name, email, phone, company, country, job_title, job_details, join_events";
if ($hasService) $cols .= ", service";
if (column_exists($pdo, 'submissions', 'interest')) $cols .= ", interest";

$subs = $pdo->query("
  SELECT $cols
  FROM submissions
  ORDER BY created_at DESC
  LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);

$regs = $pdo->query("
  SELECT id, created_at, event_id, email
  FROM event_regs
  ORDER BY created_at DESC
  LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);

/* ------------ Survey list ------------ */
$survey = ['count' => 0, 'average' => null, 'latest' => []];
try {
  $survey['count'] = (int)$pdo->query("SELECT COUNT(*) FROM survey_responses")->fetchColumn();
  $survey['average'] = $pdo->query("SELECT ROUND(AVG(rating),2) FROM survey_responses")->fetchColumn();
  $survey['latest'] = $pdo->query("
    SELECT created_at, name, rating, comments
    FROM survey_responses
    ORDER BY created_at DESC
    LIMIT 5
  ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { /* ok if table not present */ }

/* ------------ Pretty labels for Service column ------------ */
function pretty_service(string $key): string {
  return [
    'ai-virtual-assistant'    => 'AI Virtual Assistant',
    'rapid-prototyping'       => 'Rapid Prototyping',
    'custom-chatbot'          => 'Custom Chatbot',
    'ai-demo-sessions'        => 'AI Demo Sessions',
    'workshops-training'      => 'Workshops & Training',
    'consulting-integration'  => 'Consulting & Integration',
  ][$key] ?? $key;
}

function display_service(array $r): string {
  if (!empty($r['service'])) return pretty_service((string)$r['service']);
  if (!empty($r['interest'])) {
    if ($r['interest'] === 'ai-assistant') return 'AI Virtual Assistant';
    if ($r['interest'] === 'prototyping')  return 'Rapid Prototyping';
    if ($r['interest'] === 'both')         return 'AI Virtual Assistant / Rapid Prototyping';
    return (string)$r['interest'];
  }
  return '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>AI-Solutions | Admin Dashboard</title>
  <link rel="stylesheet" href="style.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem}
    .stat{padding:1rem;border:1px solid rgba(148,163,184,.15);border-radius:12px;background:rgba(15,23,42,.94)}
    .stat-num{font-size:2rem;font-weight:800;line-height:1}
    .muted{color:#9aa4b2}
    .table-wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;border:1px solid rgba(148,163,184,.15);border-radius:12px;overflow:hidden}
    thead th{background:linear-gradient(180deg, rgba(96,165,250,.22), transparent);text-align:left;padding:.8rem .9rem}
    tbody td{padding:.7rem .9rem;border-top:1px solid rgba(148,163,184,.15)}
    .site-header{position:sticky;top:0;z-index:10}
    .card{margin-bottom:1.25rem}
    .btn.secondary{cursor:pointer}
  </style>
</head>
<body>
<header class="site-header">
  <div class="wrap">
    <h1>AI-Solutions Admin</h1>
    <nav class="nav" aria-label="Admin">
      <a href="index.html">View site</a>
      <a href="logout.php">Logout (<?= h($_SESSION['admin_user'] ?? 'admin') ?>)</a>
    </nav>
  </div>
</header>

<main class="wrap">
  <section class="card">
    <h2>Dashboard</h2>

    <div class="stats" role="region" aria-label="KPIs">
      <div class="stat">
        <div class="stat-num"><?= h($kpis['submissions']) ?></div>
        <div>Total Submissions</div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= h($kpis['events']) ?></div>
        <div>Event Registrations</div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= h($kpis['assistant']) ?></div>
        <div>AI Assistant Requests</div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= h($kpis['proto']) ?></div>
        <div>Prototyping Requests</div>
      </div>
      <?php if ($avgRating !== null): ?>
      <div class="stat">
        <div class="stat-num"><?= h(number_format($avgRating, 1)) ?></div>
        <div>Avg. Survey Rating</div>
      </div>
      <?php endif; ?>
    </div>

    <h3 style="margin-top:1.25rem">Requests by Service</h3>
    <canvas id="serviceChart" height="260"></canvas>
  </section>

  <section class="card">
    <h3>Recent Event Registrations</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Date</th><th>Event</th><th>Email</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php if (!$regs): ?>
            <tr><td colspan="4" class="muted">No registrations yet.</td></tr>
          <?php else: foreach ($regs as $r): ?>
            <tr>
              <td><?= h($r['created_at']) ?></td>
              <td><?= h($r['event_id']) ?></td>
              <td><?= h($r['email']) ?></td>
              <td>
                <form method="post" action="delete.php" onsubmit="return confirm('Delete this registration?')">
                  <input type="hidden" name="type" value="event_reg">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn secondary" title="Delete" aria-label="Delete">🗑️</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h3>All Submissions</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Date</th><th>Name</th><th>Email</th><th>Phone</th>
            <th>Company</th><th>Country</th><th>Job Title</th><th>Job Details</th>
            <th>Service</th><th>Join Events</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$subs): ?>
            <tr><td colspan="11" class="muted">No submissions yet.</td></tr>
          <?php else: foreach ($subs as $s): ?>
            <tr>
              <td><?= h($s['created_at']) ?></td>
              <td><?= h($s['name']) ?></td>
              <td><?= h($s['email']) ?></td>
              <td><?= h($s['phone']) ?></td>
              <td><?= h($s['company']) ?></td>
              <td><?= h($s['country']) ?></td>
              <td><?= h($s['job_title'] ?? '') ?></td>
              <td><?= h(mb_strimwidth((string)($s['job_details'] ?? ''), 0, 80, '…')) ?></td>
              <td><?= h(display_service($s)) ?></td>
              <td><?= !empty($s['join_events']) ? 'Yes' : 'No' ?></td>
              <td>
                <form method="post" action="delete.php" onsubmit="return confirm('Delete this submission?')">
                  <input type="hidden" name="type" value="submission">
                  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <button class="btn secondary" title="Delete" aria-label="Delete">🗑️</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h3>Survey Feedback</h3>
    <p>
      Total responses: <?= h($survey['count']) ?>
      <?php if ($survey['average'] !== null): ?>
        &nbsp;&bull;&nbsp;Average rating: <?= h(number_format((float)$survey['average'], 1)) ?>
      <?php endif; ?>
    </p>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Date</th><th>Name</th><th>Rating</th><th>Comment</th></tr>
        </thead>
        <tbody>
          <?php if (!$survey['latest']): ?>
            <tr><td colspan="4" class="muted">No feedback yet.</td></tr>
          <?php else: foreach ($survey['latest'] as $f): ?>
            <tr>
              <td><?= h($f['created_at']) ?></td>
              <td><?= h($f['name'] ?? '') ?></td>
              <td><?= h($f['rating']) ?></td>
              <td><?= h($f['comments'] ?? '') ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<script>
(function() {
  const el = document.getElementById('serviceChart');
  if (!el) return;

  // Destroy previous instance if hot-reloaded
  if (window.Chart && Chart.getChart) {
    const prev = Chart.getChart(el);
    if (prev) prev.destroy();
  }

  const labels = <?= json_encode($serviceLabels, JSON_UNESCAPED_SLASHES) ?>;
  const data   = <?= json_encode($serviceData) ?>;

  new Chart(el, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Requests',
        data,
        backgroundColor: [
          'rgba(59,130,246,0.7)',   // blue
          'rgba(16,185,129,0.7)',   // green
          'rgba(99,102,241,0.7)',   // indigo
          'rgba(245,158,11,0.7)',   // amber
          'rgba(236,72,153,0.7)',   // pink
          'rgba(239,68,68,0.7)'     // red
        ],
        borderColor: [
          'rgba(59,130,246,1)',
          'rgba(16,185,129,1)',
          'rgba(99,102,241,1)',
          'rgba(245,158,11,1)',
          'rgba(236,72,153,1)',
          'rgba(239,68,68,1)'
        ],
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      animation: false,
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
      plugins: { legend: { display: false } }
    }
  });
})();
</script>
</body>
</html>
