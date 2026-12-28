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
if (!$xoopsUser || !$helper->getConfig('whosnot_going') || !in_array($mode, ['add', 'remove'], true)) {
    redirect_header('index.php', 3, _NOPERM, false);
}
$event = $eventId > 0 ? $eventHandler->getEvent($eventId) : false;
if (!$event) {
    redirect_header('index.php', 3, _NOPERM, false);
}
$memberUid = (int)$xoopsUser->getVar('uid');

if ('remove' === $mode) {
    $eventNotMemberHandler->deleteEventNotMember([$eventId, $memberUid]);
    sendMail2member($mode, $eventId, $memberUid, _MD_EXTCAL_SUBJECT_4, _MD_EXTCAL_MSG_4);
    redirect_header('event.php?event=' . $eventId, 3, _MD_EXTCAL_WHOSNOT_GOING_REMOVED_TO_EVENT, false);
}
$eventNotMemberHandler->createEventNotMember(['event_id' => $eventId, 'uid' => $memberUid]);
sendMail2member($mode, $eventId, $memberUid, _MD_EXTCAL_SUBJECT_3, _MD_EXTCAL_MSG_3);
redirect_header('event.php?event=' . $eventId, 3, _MD_EXTCAL_WHOSNOT_GOING_ADDED_TO_EVENT, false);
