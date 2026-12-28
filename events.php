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
 * The events of a period for the calendar page, as JSON
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Agenda, Helper};

require_once __DIR__ . '/preloads/autoloader.php';
require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsLogger']->activated = false;
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-cache');

$from = strtotime(substr(Request::getString('start', '', 'GET'), 0, 10));
$to   = strtotime(substr(Request::getString('end', '', 'GET'), 0, 10));
if (!$from || !$to || $to <= $from || $to - $from > 400 * 86400) {
    http_response_code(400);
    exit('[]');
}
$cat    = Request::getInt('cat', 0, 'GET');
$events = [];
foreach ((new Agenda(Helper::getInstance()))->between($from, $to - 1, $cat ? [$cat] : []) as $event) {
    $events[] = array_filter([
        'id'            => $event['id'] . '-' . date('Ymd', $event['start']),
        'title'         => $event['title'],
        'start'         => date($event['allDay'] ? 'Y-m-d' : 'Y-m-d\TH:i:s', $event['start']),
        // the calendar wants the day after the last one
        'end'           => $event['allDay'] ? date('Y-m-d', strtotime('+1 day', $event['end'])) : ($event['end'] > $event['start'] ? date('Y-m-d\TH:i:s', $event['end']) : null),
        'allDay'        => $event['allDay'],
        'url'           => $event['url'],
        'color'         => $event['color'],
        'contrastColor' => $event['ink'],
        'extendedProps' => ['place' => $event['place'], 'category' => $event['category'], 'text' => mb_substr($event['text'], 0, 200), 'icon' => $event['icon']],
    ], static fn($value): bool => null !== $value);
}
echo json_encode($events, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
