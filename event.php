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
 * One event
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Agenda, Helper, Time, Utility};

require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsOption']['template_main'] = 'extcal_event_page.tpl';
require_once __DIR__ . '/header.php';

$helper  = Helper::getInstance();
$eventId = Request::getInt('event', 0, 'GET');
$object  = $eventHandler->getEvent($eventId);
if (!$object) {
    redirect_header('calendar.php', 3, _NOPERM);
}
$event = $eventHandler->objectToArray($object, ['cat_id', 'event_submitter']);
$eventHandler->serverTimeToUserTime($event);

// a repeated event: the date the visitor came from, and the next ones
$agenda = new Agenda($helper);
$dates  = [];
$date   = Request::getString('date', '', 'GET');
if ($event['event_isrecur']) {
    $length = $event['event_end'] - $event['event_start'];
    $wanted = preg_match('/^\d{4}-\d\d-\d\d$/', $date) ? (int)strtotime($date) : 0;
    foreach ($agenda->between($wanted ?: time(), strtotime('+10 years', $wanted ?: time()), [], $eventId) as $one) {
        if ($wanted && !$dates && date('Y-m-d', $one['start']) === $date) {
            $event['event_start'] = $one['start'];
            $event['event_end']   = $one['start'] + $length;
        }
        $dates[] = ['name' => $timeHandler->getFormatedDate(Time::momentFormat(), $one['start']), 'url' => htmlspecialchars($one['url'], ENT_QUOTES)];
        if (6 === count($dates)) {
            break;
        }
    }
}
$eventHandler->formatEventDate($event, Time::momentFormat());

$place = (int)$event['event_location'] ? $locationHandler->get((int)$event['event_location']) : null;
$files = $fileHandler->objectToArray($fileHandler->getEventFiles($eventId));
$fileHandler->formatFilesSize($files);

$user   = $agenda->user();
$uid    = $user ? (int)$user->getVar('uid') : 0;
$groups = [];
foreach (['whos_going' => [$eventmemberHandler, 'event_member.php', _MD_EXTCAL_WHOS_GOING, _MD_EXTCAL_I_COME, _MD_EXTCAL_I_COME_UNDO], 'whosnot_going' => [$eventNotMemberHandler, 'event_notmember.php', _MD_EXTCAL_WHOSNOT_GOING, _MD_EXTCAL_I_DONT_COME, _MD_EXTCAL_I_DONT_COME_UNDO]] as $setting => [$handler, $action, $title, $add, $undo]) {
    if (!$helper->getConfig($setting)) {
        continue;
    }
    $members = $handler->getMembers($eventId);
    $mine    = $uid && isset($members[$uid]);
    $full    = 'whos_going' === $setting && $event['event_nbmember'] > 0 && count($members) >= $event['event_nbmember'];
    $groups[] = [
        'title'  => $title,
        'number' => count($members) . ('whos_going' === $setting && $event['event_nbmember'] > 0 ? ' / ' . $event['event_nbmember'] : ''),
        'people' => array_map(static fn($member): array => ['uid' => $member->getVar('uid'), 'uname' => $member->getVar('uname')], array_values($members)),
        'button' => $uid ? ($mine ? $undo : ($full ? '' : $add)) : '',
        'full'   => $full && !$mine,
        'mode'   => $mine ? 'remove' : 'add',
        'action' => $action,
    ];
}

$isAdmin = $user && $user->isAdmin($helper->getModule()->getVar('mid'));
$stored  = [(int)$object->getVar('event_start'), (int)$object->getVar('event_end')];
$shift   = $event['event_isrecur'] ? $event['event_start'] - (int)xoops_getUserTimestamp($stored[0], $timeHandler->getUserTimeZone($user)) : 0;
$plain   = static fn($html): string => trim(html_entity_decode(strip_tags((string)$html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$xoopsTpl->assign('google', htmlspecialchars('https://calendar.google.com/calendar/render?' . http_build_query([
    'action'   => 'TEMPLATE',
    'text'     => $plain($event['event_title']),
    'dates'    => gmdate('Ymd\THis\Z', $stored[0] + $shift) . '/' . gmdate('Ymd\THis\Z', $stored[1] + $shift),
    'details'  => mb_substr($plain($event['event_desc']), 0, 800),
    'location' => $place ? trim($plain($place->getVar('nom')) . ', ' . $plain($place->getVar('adresse')) . ', ' . $plain($place->getVar('ville')), ', ') : '',
]), ENT_QUOTES));
$xoopsTpl->assign('icon', Utility::iconUrl((string)$object->getVar('event_icone', 'n'), (string)($event['cat']['cat_icone'] ?? '')));
$xoopsTpl->assign('event', $event);
$xoopsTpl->assign('dates', $dates);
$xoopsTpl->assign('place', $place ? $locationHandler->objectToArray($place) : null);
$xoopsTpl->assign('files', $files);
$xoopsTpl->assign('groups', $groups);
$xoopsTpl->assign('token', $GLOBALS['xoopsSecurity']->getTokenHTML());
$xoopsTpl->assign('mayDelete', $isAdmin);
$xoopsTpl->assign('mayEdit', $isAdmin || ($uid && (int)$event['user']['uid'] === $uid && $permHandler->isAllowed($user, 'extcal_cat_edit', (int)$event['cat']['cat_id'])));
foreach (['Location', 'Price', 'Organizer', 'Contact', 'Url', 'Email', 'Address', 'File', 'Picture'] as $part) {
    $xoopsTpl->assign('show' . $part, (bool)$helper->getConfig('formShow' . $part));
}
$xoopsTpl->assign('xoops_pagetitle', $event['event_title']);
$xoTheme->addStylesheet('modules/extcal/assets/css/extcal.css');

require XOOPS_ROOT_PATH . '/include/comment_view.php';
require_once XOOPS_ROOT_PATH . '/footer.php';
