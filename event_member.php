<?php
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
 * @copyright    {@link https://xoops.org/ XOOPS Project}
 * @license      {@link https://www.gnu.org/licenses/gpl-2.0.html GNU GPL 2 or later}
 * @package      extcal
 * @author       XOOPS Development Team,
 */

use Xmf\Request;
use XoopsModules\Extcal\Helper;

require_once __DIR__ . '/header.php';
require_once __DIR__ . '/include/constantes.php';
require_once __DIR__ . '/include/mail_fnc.php';

/** @var Helper $helper */
$helper  = Helper::getInstance();
$eventId = Request::getInt('event', 0, 'POST');
$mode    = Request::getString('mode', '', 'POST');

// Everything is checked before anything is saved or sent
if (!$GLOBALS['xoopsSecurity']->check()) {
    redirect_header('index.php', 3, _NOPERM . '<br>' . implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
}
if (!$xoopsUser || !$helper->getConfig('whos_going') || !in_array($mode, ['add', 'remove'], true)) {
    redirect_header('index.php', 3, _NOPERM, false);
}
$event = $eventId > 0 ? $eventHandler->getEvent($eventId) : false;
if (!$event) {
    redirect_header('index.php', 3, _NOPERM, false);
}
$memberUid = (int)$xoopsUser->getVar('uid');

if ('remove' === $mode) {
    $eventmemberHandler->deleteEventmember([$eventId, $memberUid]);
    sendMail2member($mode, $eventId, $memberUid, _MD_EXTCAL_SUBJECT_2, _MD_EXTCAL_MSG_2);
    redirect_header('event.php?event=' . $eventId, 3, _MD_EXTCAL_WHOS_GOING_REMOVED_TO_EVENT, false);
}
if ($event->getVar('event_nbmember') > 0 && $eventmemberHandler->getNbMember($eventId) >= $event->getVar('event_nbmember')) {
    sendMail2member($mode, $eventId, $memberUid, _MD_EXTCAL_SUBJECT_0, _MD_EXTCAL_MSG_0);
    redirect_header('event.php?event=' . $eventId, 3, _MD_EXTCAL_MAX_MEMBER_REACHED, false);
}
$eventmemberHandler->createEventmember(['event_id' => $eventId, 'uid' => $memberUid]);
sendMail2member($mode, $eventId, $memberUid, _MD_EXTCAL_SUBJECT_1, _MD_EXTCAL_MSG_1);
redirect_header('event.php?event=' . $eventId, 3, _MD_EXTCAL_WHOS_GOING_ADDED_TO_EVENT, false);
