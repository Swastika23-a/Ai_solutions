<?php
// calendar.php — downloads an .ics file for a given event (?event=ev1)
// Place this file in the same folder as events.html.

$id = isset($_GET['event']) ? strtolower(trim($_GET['event'])) : 'ev1';

// Define events (edit to your real schedule; times are UTC with 'Z')
$events = [
  'ev1' => [
    'title'       => 'AI Demo Session',
    'description' => 'Experience our AI assistant live in action.',
    'dtstart'     => '20251005T100000Z',
    'dtend'       => '20251005T110000Z',
    'location'    => 'Online Webinar (Zoom link sent after registration)',
  ],
  'ev2' => [
    'title'       => 'Prototyping Workshop',
    'description' => 'Hands-on rapid prototyping with our team.',
    'dtstart'     => '20251012T090000Z',
    'dtend'       => '20251012T103000Z',
    'location'    => 'AI-Solutions Studio, Wellington',
  ],
];

if (!isset($events[$id])) { $id = 'ev1'; }
$e = $events[$id];

// Build ICS fields
$uid   = uniqid('aisol-') . '@ai-solutions.local';
$now   = gmdate('Ymd\THis\Z');
$title = addcslashes($e['title'],       "\\,;\"");
$desc  = addcslashes($e['description'], "\\,;\"");
$loc   = addcslashes($e['location'],    "\\,;\"");

// Output headers (no whitespace before PHP!)
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="ai-solutions-'.$id.'.ics"');

// Print ICS (CRLF line endings)
echo "BEGIN:VCALENDAR\r\n";
echo "PRODID:-//AI-Solutions//Events//EN\r\n";
echo "VERSION:2.0\r\n";
echo "CALSCALE:GREGORIAN\r\n";
echo "METHOD:PUBLISH\r\n";
echo "BEGIN:VEVENT\r\n";
echo "UID:$uid\r\n";
echo "DTSTAMP:$now\r\n";
echo "DTSTART:{$e['dtstart']}\r\n";
echo "DTEND:{$e['dtend']}\r\n";
echo "SUMMARY:$title\r\n";
echo "DESCRIPTION:$desc\r\n";
echo "LOCATION:$loc\r\n";
echo "END:VEVENT\r\n";
echo "END:VCALENDAR\r\n";
