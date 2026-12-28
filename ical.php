<?php declare(strict_types=1);

/*
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * The events for other calendar programs (iCalendar, RFC 5545): all, one category or one event
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Agenda, Helper};

require_once __DIR__ . '/preloads/autoloader.php';
require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsLogger']->activated = false;

$helper  = Helper::getInstance();
$cat     = Request::getInt('cat', 0, 'GET');
$eventId = Request::getInt('event', 0, 'GET');
$from    = $eventId ? 0 : strtotime('-31 days');
$events  = (new Agenda($helper))->between($from, strtotime($eventId ? '+10 years' : '+1 year'), $cat ? [$cat] : [], $eventId, true);
if ($eventId && !$events) {
    http_response_code(404);
    exit;
}

$text = static fn(string $value): string => str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
$host = (string)parse_url(XOOPS_URL, PHP_URL_HOST);
$name = html_entity_decode($GLOBALS['xoopsConfig']['sitename'] . ' - ' . $helper->getModule()->getVar('name'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$rows = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//XOOPS//extCal//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:' . $text($name)];
foreach ($events as $event) {
    // the stored moment is exact, so every program shows it in the time zone of its user; whole days have no time zone
    array_push(
        $rows,
        'BEGIN:VEVENT',
        'UID:event-' . $event['id'] . '-' . date('Ymd', $event['start']) . '@' . $host,
        'DTSTAMP:' . gmdate('Ymd\THis\Z', $event['made'] ?: $event['start']),
        $event['allDay'] ? 'DTSTART;VALUE=DATE:' . date('Ymd', $event['start']) : 'DTSTART:' . gmdate('Ymd\THis\Z', $event['start']),
        $event['allDay'] ? 'DTEND;VALUE=DATE:' . date('Ymd', strtotime('+1 day', $event['end'])) : 'DTEND:' . gmdate('Ymd\THis\Z', $event['end']),
        'SUMMARY:' . $text($event['title']),
        'DESCRIPTION:' . $text($event['text']),
        'LOCATION:' . $text($event['place']),
        'CATEGORIES:' . $text($event['category']),
        'URL:' . $event['url'],
        'END:VEVENT'
    );
}
$rows[] = 'END:VCALENDAR';

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: ' . ($eventId ? 'attachment' : 'inline') . '; filename="calendar.ics"');
foreach ($rows as $row) {
    // a line has 75 bytes at most; the rest goes to the next one after a space
    $line = '';
    foreach (mb_str_split($row) as $letter) {
        if (strlen($line) + strlen($letter) > 74) {
            echo $line, "\r\n";
            $line = ' ';
        }
        $line .= $letter;
    }
    echo $line, "\r\n";
}
