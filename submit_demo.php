<?php
// process_contact.php
declare(strict_types=1);
include __DIR__ . '/header.php';

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils_mail.php';
require_once __DIR__ . '/utils_ics.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405); // Method Not Allowed
  exit;
}

/* ---- Validate input ---- */
$required = ['name', 'email', 'phone', 'interest'];
foreach ($required as $r) {
  if (!isset($_POST[$r]) || trim((string)$_POST[$r]) === '') {
    http_response_code(422);
    exit('Missing fields');
  }
}

$name     = trim((string)($_POST['name'] ?? ''));
$email    = trim((string)($_POST['email'] ?? ''));
$phone    = trim((string)($_POST['phone'] ?? ''));
$company  = trim((string)($_POST['company'] ?? ''));
$country  = trim((string)($_POST['country'] ?? ''));
$interest = (string)($_POST['interest'] ?? '');
$join     = isset($_POST['joinEvents']) ? 1 : 0; // checkbox name matches your form
$preferred = trim((string)($_POST['preferredEvent'] ?? ''));
$preferred = mb_substr($preferred, 0, 60);

$jobTitle = trim((string)($_POST['jobTitle'] ?? ''));
$jobDetails = trim((string)($_POST['jobDetails'] ?? ''));
// Truncate to safe lengths
$jobTitle  = mb_substr($jobTitle, 0, 160);
$jobDetails = mb_substr($jobDetails, 0, 5000);

// Basic guards
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(422);
  exit('Invalid email');
}

$validInterests = ['ai-assistant','prototyping','both'];
if (!in_array($interest, $validInterests, true)) {
  http_response_code(422);
  exit('Invalid interest');
}

// Optional: trim to reasonable DB lengths (avoid oversized input)
$name    = mb_substr($name,    0, 120);
$email   = mb_substr($email,   0, 160);
$phone   = mb_substr($phone,   0, 60);
$company = mb_substr($company, 0, 160);
$country = mb_substr($country, 0, 120);

/* ---- Store in DB ---- */
try {
  $pdo = db();
  $stmt = $pdo->prepare("
    INSERT INTO submissions (name,email,phone,company,country,job_title,job_details,interest,join_events)
    VALUES (?,?,?,?,?,?,?,?,?)
  ");
  $stmt->execute([$name, $email, $phone, $company, $country, $jobTitle, $jobDetails, $interest, $join]);
} catch (Throwable $e) {
  // Log if you want: error_log('contact insert failed: '.$e->getMessage());
  // Redirect back with error flag
  $base = rtrim(dirname($_SERVER['PHP_SELF']), '/\\'); // e.g. /ai_solutions
  header('Location: ' . $base . '/contact.html?ok=0', true, 303);
  exit;
}

/* ---- Send confirmation email (optional ICS attached) ---- */
$demoTitle = 'AI-Solutions Demo';
$extra = $preferred !== '' ? ("<p><b>Preferred event:</b> " . htmlspecialchars($preferred, ENT_QUOTES, 'UTF-8') . "</p>") : '';
$body = "<p>Hi " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ",</p>
<p>Thanks for your interest. We’ll contact you shortly to schedule a demo.</p>" . $extra . "
<p>– AI-Solutions</p>";

// Example slot; replace with real scheduling if you have it
$start = time() + 7 * 24 * 3600; // +1 week
$end   = $start + 30 * 60;       // 30 minutes
$ics   = build_ics($demoTitle, 'Your demo with AI-Solutions', $start, $end, 'Online');

// If sending fails, we still redirect to ok=1 (form was stored). Adjust to taste.
try {
  send_confirmation_email($email, $name, 'Demo request received – AI-Solutions', $body, $ics, 'ai_solutions_demo.ics');
} catch (Throwable $e) {
  // error_log('mail failed: '.$e->getMessage());
}

/* ---- Redirect (PRG) ---- */
$base = rtrim(dirname($_SERVER['PHP_SELF']), '/\\'); // no /public in path
header('Location: ' . $base . '/contact.html?ok=1', true, 303);
exit;
