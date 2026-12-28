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
use XoopsModules\Extcal\{
    Helper,
    Utility
};

require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsOption']['template_main'] = 'extcal_post.tpl';
require_once __DIR__ . '/header.php';

/** @var Helper $helper */
$helper  = Helper::getInstance();
$eventId = Request::getInt('event_id', 0, 'POST');
$catId   = Request::getInt('cat_id', 0, 'POST');

// A new event needs the right to submit in its category. To change an event needs the right for that event and for the category it goes to.
$allowed = $eventId > 0
    ? $eventHandler->mayChange($eventId) && $eventHandler->mayChange($eventId, $catId)
    : $permHandler->isAllowed($xoopsUser, 'extcal_cat_submit', $catId) && $permHandler->isAllowed($xoopsUser, 'extcal_cat_view', $catId);
if ('POST' !== Request::getMethod() || !$allowed) {
    redirect_header('index.php', 3, _NOPERM);
}

$texts = ['event_title', 'event_desc', 'event_contact', 'event_url', 'event_email', 'event_address', 'event_price', 'event_organisateur', 'event_icone'];
$data  = [
    'cat_id'         => $catId,
    'event_nbmember' => max(0, Request::getInt('event_nbmember', 0, 'POST')),
    'event_location' => Request::getInt('event_location', 0, 'POST'),
    'event_start'    => Request::getArray('event_start', [], 'POST'),
    'event_end'      => Request::getArray('event_end', [], 'POST'),
    'have_end'       => Request::getInt('have_end', 0, 'POST'),
    'dohtml'         => (int)$helper->getConfig('allow_html'),
];
foreach ($texts as $name) {
    $data[$name] = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

if (Request::hasVar('form_preview', 'POST')) {
    $data['event_approved'] = 1;
    $data['event_picture1'] = Utility::uploadedPictureName($_POST['file1'] ?? '');
    $data['event_picture2'] = Utility::uploadedPictureName($_POST['file2'] ?? '');
    if ($eventId > 0) {
        $data['event_id'] = $eventId;
    }

    // Creating a temporary event, so that the texts are shown like those of a saved one
    $event = $eventHandler->objectToArray($eventHandler->createEventForPreview($data), ['cat_id'], 'p');
    $eventHandler->formatEventDate($event, $helper->getConfig('event_date_event'));
    $xoopsTpl->assign('xoops_pagetitle', _MI_EXTCAL_SUBMIT_EVENT);
    $event['user'] = ['uid' => $xoopsUser ? $xoopsUser->getVar('uid') : 0, 'uname' => $xoopsUser ? $xoopsUser->getVar('uname') : ''];
    $xoopsTpl->assign('event', $event);
    $xoopsTpl->assign('event_desc', $event['event_desc']);
    $xoopsTpl->assign('event_address', $event['event_address']);

    foreach (['Icon', 'Location', 'Price', 'Organizer', 'Contact', 'Url', 'Email', 'Address', 'File', 'Picture'] as $part) {
        $xoopsTpl->assign('show' . $part, $helper->getConfig('formShow' . $part, 1));
    }
    $xoopsTpl->assign('event_attachement', []);
    $xoopsTpl->assign('isAdmin', false);
    $xoopsTpl->assign('canEdit', false);
    $xoopsTpl->assign('params', ['view' => _EXTCAL_NAV_NEW_EVENT, 'file' => _EXTCAL_FILE_NEW_EVENT]);
    $xoopsTpl->assign('tNavBar', getNavBarTabs(_EXTCAL_NAV_NEW_EVENT));

    // the form gets the texts as they were entered
    $raw = array_merge($data, ['event_start' => $event['event_start'], 'event_end' => $event['event_end'], 'event_id' => $eventId]);
    foreach ($texts as $name) {
        $raw[$name] = htmlspecialchars($raw[$name], ENT_QUOTES);
    }
    if ($eventId < 1) {
        unset($raw['event_id']);
    }
    $xoopsTpl->assign('preview', true);
    $xoopsTpl->assign('formBody', $eventHandler->getEventForm('user', 'preview', $raw)->render());

    require_once XOOPS_ROOT_PATH . '/footer.php';
    exit;
}

if (!$GLOBALS['xoopsSecurity']->check()) {
    redirect_header('index.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
}

Utility::loadImg($_POST, $data['event_picture1'], $data['event_picture2']);
$approve                = $permHandler->isAllowed($xoopsUser, 'extcal_cat_autoapprove', $catId);
$data['event_approved'] = $approve ? 1 : 0;

if ($eventId > 0) {
    $eventHandler->modifyEvent($eventId, $data);
    $fileHandler->updateEventFile($eventId);
    $fileHandler->createFile($eventId);
    if ($approve) {
        redirect_header('event.php?event=' . $eventId, 3, _MD_EXTCAL_EVENT_UPDATED, false);
    }
    redirect_header(_EXTCAL_FILE_CALMONTH, 3, _MD_EXTCAL_EVENT_PENDING, false);
}

$data['event_submitter']  = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
$data['event_submitdate'] = time();
if (!$eventHandler->createEvent($data)) {
    redirect_header(_EXTCAL_FILE_NEW_EVENT, 3, _ERRORS, false);
}
$fileHandler->createFile((int)$eventHandler->getInsertId());

/** @var \XoopsNotificationHandler $notificationHandler */
$notificationHandler = xoops_getHandler('notification');
$notificationHandler->triggerEvent('global', 0, $approve ? 'new_event' : 'new_event_pending', ['EVENT_TITLE' => $data['event_title']]);
if ($approve) {
    $cat = $categoryHandler->getCat($catId, true);
    $notificationHandler->triggerEvent('cat', $catId, 'new_event_cat', ['EVENT_TITLE' => $data['event_title'], 'CAT_NAME' => $cat ? $cat->getVar('cat_name') : '']);
}
redirect_header(_EXTCAL_FILE_CALMONTH, 3, $approve ? _MD_EXTCAL_EVENT_CREATED : _MD_EXTCAL_EVENT_PENDING, false);
