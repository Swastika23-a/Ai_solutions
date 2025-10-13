<?php
// submit_demo.php — handles the Contact / Demo Request form POST
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils_ics.php';
require_once __DIR__ . '/utils_mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit;
}

/* ----------------------------
   1) Collect & validate fields
-----------------------------*/
$trim = static function ($k, $default = '') {
  return isset($_POST[$k]) ? trim((string)$_POST[$k]) : $default;
};

$name          = $trim('name');
$email         = $trim('email', $trim('demoEmail')); // fallback if form uses demoEmail
$phone         = $trim('phone');
$company       = $trim('company');
$country       = $trim('country');
$jobTitle      = $trim('jobTitle');
$jobDetails    = $trim('jobDetails');
$service       = $trim('service');                   // NEW: from Services dropdown
$interest      = $trim('interest');                  // legacy fallback if old form posts this
$preferredEvent= $trim('preferredEvent');            // '', 'ai-demo', 'proto-workshop', 'both', 'custom'
$joinEvents    = isset($_POST['joinEvents']) ? 1 : 0;

// Basic validation: email + at least one of service/interest
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || ($service === '' && $interest === '')) {
  $base = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
  header('Location: ' . $base . '/contact.html?ok=0', true, 303);
  exit;
}

// Normalise: if service empty but legacy interest present, map it
if ($service === '' && $interest !== '') {
  // map some legacy values to new ones (best-effort)
  $map = [
    'ai-assistant'        => 'ai-virtual-assistant',
    'rapid-prototyping'   => 'rapid-prototyping',
    'internal-helpdesk'   => 'consulting-integration',
    'onboarding-sops'     => 'consulting-integration',
    'research-assistant'  => 'workshops-training',
    'security-privacy'    => 'consulting-integration',
    'multiple'            => 'consultation',
    'consultation'        => 'consultation',
  ];
  $service = $map[$interest] ?? $interest;
}

/* -------------------------------------------------
   2) Insert submission (service OR interest column)
   - Works if your DB has `service` (new) or `interest` (old)
--------------------------------------------------*/
try {
  $pdo = db();
  $pdo->beginTransaction();

  // Try new schema first (with `service` column)
  $sqlNew = "
    INSERT INTO submissions
      (name,email,phone,company,country,job_title,job_details,service,join_events,preferred_event)
    VALUES
      (:name,:email,:phone,:company,:country,:job_title,:job_details,:service,:join_events,:preferred_event)
  ";
  $stmt = $pdo->prepare($sqlNew);
  try {
    $stmt->execute([
      ':name'            => $name,
      ':email'           => $email,
      ':phone'           => $phone,
      ':company'         => $company,
      ':country'         => $country,
      ':job_title'       => $jobTitle,
      ':job_details'     => $jobDetails,
      ':service'         => $service,
      ':join_events'     => $joinEvents,
      ':preferred_event' => $preferredEvent,
    ]);
  } catch (\Throwable $e) {
    // Fallback to legacy schema (`interest` instead of `service`, no preferred_event)
    $sqlOld = "
      INSERT INTO submissions
        (name,email,phone,company,country,job_title,job_details,interest,join_events)
      VALUES
        (:name,:email,:phone,:company,:country,:job_title,:job_details,:interest,:join_events)
    ";
    $stmt = $pdo->prepare($sqlOld);
    $stmt->execute([
      ':name'        => $name,
      ':email'       => $email,
      ':phone'       => $phone,
      ':company'     => $company,
      ':country'     => $country,
      ':job_title'   => $jobTitle,
      ':job_details' => $jobDetails,
      ':interest'    => $service,   // store mapped `service` into legacy `interest`
      ':join_events' => $joinEvents,
    ]);
  }

  /* ---------------------------------------------
     3) Optional: Create an event registration row
     - if user selected a preferred event OR ticked join events
  ----------------------------------------------*/
  $shouldCreateEventReg =
    ($preferredEvent !== '' && $preferredEvent !== 'custom') || ($joinEvents === 1);

  if ($shouldCreateEventReg) {
    // If user chose 'both', register two logical rows; else map single
    $eventsToAdd = [];
    if ($preferredEvent === 'both') {
      $eventsToAdd = ['ai-demo', 'proto-workshop'];
    } elseif ($preferredEvent === 'ai-demo' || $preferredEvent === 'proto-workshop') {
      $eventsToAdd = [$preferredEvent];
    } else {
      // When only "Join Events" was ticked without a selection, default to ai-demo
      $eventsToAdd = ['ai-demo'];
    }

    $insReg = $pdo->prepare("INSERT INTO event_regs (event_id, email) VALUES (?, ?)");
    foreach ($eventsToAdd as $ev) {
      $insReg->execute([$ev, $email]);
    }
  }

  $pdo->commit();

} catch (\Throwable $e) {
  if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
  // error_log('submit_demo failed: ' . $e->getMessage());
  $base = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
  header('Location: ' . $base . '/contact.html?ok=0', true, 303);
  exit;
}

/* ---------------------------------------------
   4) Send confirmation email (+ optional ICS)
----------------------------------------------*/
$subject = 'We received your request — AI-Solutions';
$html    = '<p>Thanks ' . htmlspecialchars($name ?: 'there') . ',</p>'
         . '<p>Your request has been received. We\'ll get back to you shortly.</p>'
         . '<p><strong>Selected service:</strong> ' . htmlspecialchars($service) . '</p>';

$attachIcs   = null;
$attachName  = null;

if ($preferredEvent === 'ai-demo' || $preferredEvent === 'proto-workshop' || $preferredEvent === 'both') {
  // Create a basic future slot (example: +7 days, 45 minutes)
  $start = time() + 7 * 24 * 3600;
  $end   = $start + 45 * 60;

  $title = ($preferredEvent === 'proto-workshop')
           ? 'Prototyping Workshop'
           : 'AI Demo Session';

  // If 'both', just name the ICS generically
  if ($preferredEvent === 'both') {
    $title = 'AI Demo Session & Prototyping Workshop';
  }

  $attachIcs  = build_ics($title, 'Scheduled via AI-Solutions contact form.', $start, $end, 'Online');
  $attachName = 'invite.ics';

  $html .= '<p>We\'ve attached a calendar invite for your convenience.</p>';
}

try {
  send_confirmation_email(
    $email,
    $name ?: $email,
    $subject,
    $html,
    $attachIcs,
    $attachName
  );
} catch (\Throwable $e) {
  // Do not block success on mail failure
}

/* ---------------------------------------------
   5) Redirect back to Contact page
----------------------------------------------*/
$base = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
header('Location: ' . $base . '/contact.html?ok=1', true, 303);
exit;
