<?php
// utils_ics.php
function build_ics($summary, $description, $startTimestamp, $endTimestamp, $location = 'Online') {
    // timestamps: Unix epoch (UTC). If using local times, convert to UTC or set TZ lines.
    $dtStart = gmdate('Ymd\THis\Z', $startTimestamp);
    $dtEnd   = gmdate('Ymd\THis\Z', $endTimestamp);
    $uid     = uniqid('aisol-');
    $ics = "BEGIN:VCALENDAR\r\n"
         . "VERSION:2.0\r\n"
         . "PRODID:-//AI-Solutions//EN\r\n"
         . "METHOD:REQUEST\r\n"
         . "BEGIN:VEVENT\r\n"
         . "UID:$uid\r\n"
         . "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n"
         . "DTSTART:$dtStart\r\n"
         . "DTEND:$dtEnd\r\n"
         . "SUMMARY:" . addcslashes($summary, ",;") . "\r\n"
         . "DESCRIPTION:" . addcslashes($description, ",;") . "\r\n"
         . "LOCATION:" . addcslashes($location, ",;") . "\r\n"
         . "END:VEVENT\r\n"
         . "END:VCALENDAR\r\n";
    return $ics;
}
