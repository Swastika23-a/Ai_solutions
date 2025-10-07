<?php
// dashboard.php — Admin area
require_once __DIR__ . '/guard.php'; // redirects to login if not authenticated
require_once __DIR__ . '/db.php';

$pdo = db();

/* ---------- KPIs ---------- */
$kpis = [
  'submissions' => (int)$pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn(),
  'events'      => (int)$pdo->query("SELECT COUNT(*) FROM event_regs")->fetchColumn(),
  'assistant'   => (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE interest IN ('ai-assistant','both')")->fetchColumn(),
  'proto'       => (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE interest IN ('prototyping','both')")->fetchColumn(),
];

// Optional survey average (ignore if table not present)
$avgRating = null;
try {
  $val = $pdo->query("SELECT ROUND(AVG(rating),2) FROM survey_responses")->fetchColumn();
  if ($val !== false && $val !== null) $avgRating = (float)$val;
} catch (Throwable $e) { /* table may not exist yet */ }

/* ---------- Tables ---------- */
$subs = $pdo->query("
  SELECT id, created_at,name,email,phone,company,country,job_title,job_details,interest,join_events
  FROM submissions
  ORDER BY created_at DESC
  LIMIT 200
")->fetchAll();

$regs = $pdo->query("
  SELECT id, created_at,event_id,email
  FROM event_regs
  ORDER BY created_at DESC
  LIMIT 200
")->fetchAll();
/* -------- Survey Results -------- */
$survey = [
  'count'   => 0,
  'average' => null,
  'latest'  => [],
];

try {
  // Count and average rating
  $survey['count'] = (int)$pdo->query("SELECT COUNT(*) FROM survey_responses")->fetchColumn();
  $survey['average'] = $pdo->query("SELECT ROUND(AVG(rating),2) FROM survey_responses")->fetchColumn();

  // Last 5 feedback comments
  $survey['latest'] = $pdo->query("
    SELECT created_at, name, rating, comments
    FROM survey_responses
    ORDER BY created_at DESC
    LIMIT 5
  ")->fetchAll();
} catch (Throwable $e) {
  // Ignore if table not present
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
    .stat{padding:1rem;border:var(--border,1px solid rgba(148,163,184,.15));border-radius:12px;background:color-mix(in oklab, var(--card,#0f172a) 94%, transparent)}
    .stat-num{font-size:2rem;font-weight:800;line-height:1}
    .muted{color:var(--muted,#9aa4b2)}
    .table-wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;border:var(--border,1px solid rgba(148,163,184,.15));border-radius:12px;overflow:hidden}
    thead th{background:linear-gradient(180deg, color-mix(in oklab, var(--brand,#60a5fa) 22%, transparent), transparent);text-align:left;padding:.8rem .9rem}
    tbody td{padding:.7rem .9rem;border-top:var(--border,1px solid rgba(148,163,184,.15))}
    .site-header{position:sticky;top:0;z-index:10}
  </style>
</head>
<body>
<header class="site-header">
  <div class="wrap">
    <h1>AI-Solutions Admin</h1>
    <nav class="nav" aria-label="Admin">
      <a href="index.html">View site</a>
      <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['admin_user']) ?>)</a>
    </nav>
  </div>
</header>

<main class="wrap">
  <section class="card">
    <h2>Dashboard</h2>

    <div class="stats">
      <div class="stat">
        <div class="stat-num"><?= $kpis['submissions'] ?></div>
        <div>Total Submissions</div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= $kpis['events'] ?></div>
        <div>Event Registrations</div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= $kpis['assistant'] ?></div>
        <div>AI Assistant Interest</div>
      </div>
      <div class="stat">
        <div class="stat-num"><?= $kpis['proto'] ?></div>
        <div>Prototyping Interest</div>
      </div>
      <?php if ($avgRating !== null): ?>
      <div class="stat">
        <div class="stat-num"><?= number_format($avgRating, 1) ?></div>
        <div>Avg. Survey Rating</div>
      </div>
      <?php endif; ?>
    </div>

    <h3 style="margin-top:1.25rem">Requests by Service</h3>
    <canvas id="interestChart" height="260"></canvas>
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
              <td><?= htmlspecialchars($r['created_at']) ?></td>
              <td><?= htmlspecialchars($r['event_id']) ?></td>
              <td><?= htmlspecialchars($r['email']) ?></td>
              <td>
                <form method="post" action="delete.php" onsubmit="return confirm('Delete this registration?')">
                  <input type="hidden" name="type" value="event_reg">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn secondary" title="Delete" aria-label="Delete">
                    🗑️
                  </button>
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
            <th>Company</th><th>Country</th><th>Job Title</th><th>Job Details</th><th>Interest</th><th>Join Events</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$subs): ?>
            <tr><td colspan="9" class="muted">No submissions yet.</td></tr>
          <?php else: foreach ($subs as $s): ?>
            <tr>
              <td><?= htmlspecialchars($s['created_at']) ?></td>
              <td><?= htmlspecialchars($s['name']) ?></td>
              <td><?= htmlspecialchars($s['email']) ?></td>
              <td><?= htmlspecialchars($s['phone']) ?></td>
              <td><?= htmlspecialchars($s['company']) ?></td>
              <td><?= htmlspecialchars($s['country']) ?></td>
              <td><?= htmlspecialchars($s['job_title'] ?? '') ?></td>
              <td><?= htmlspecialchars(mb_strimwidth($s['job_details'] ?? '', 0, 80, '…')) ?></td>
              <td><?= htmlspecialchars($s['interest']) ?></td>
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
      Total responses: <?= $survey['count'] ?>
      <?php if ($survey['average'] !== null): ?>
        &nbsp;&bull;&nbsp;Average rating: <?= number_format((float)$survey['average'], 1) ?>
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
              <td><?= htmlspecialchars($f['created_at']) ?></td>
              <td><?= htmlspecialchars($f['name'] ?? '') ?></td>
              <td><?= htmlspecialchars($f['rating']) ?></td>
              <td><?= htmlspecialchars($f['comments'] ?? '') ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<script>
new Chart(document.getElementById('interestChart'), {
  type: 'bar',
  data: {
    labels: ['AI Assistant', 'Prototyping', 'Event Regs', 'Submissions'],
    datasets: [{
      label: 'Count',
      data: [<?= $kpis['assistant'] ?>, <?= $kpis['proto'] ?>, <?= $kpis['events'] ?>, <?= $kpis['submissions'] ?>],
      backgroundColor: [
        'rgba(59,130,246,0.7)',  // blue
        'rgba(16,185,129,0.7)',  // green
        'rgba(245,158,11,0.7)',  // orange
        'rgba(239,68,68,0.7)'    // red
      ],
      borderColor: [
        'rgba(59,130,246,1)',
        'rgba(16,185,129,1)',
        'rgba(245,158,11,1)',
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
</script>
</body>
</html>
