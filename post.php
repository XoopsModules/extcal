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
 * Takes the form for a new or a changed event
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Helper, Utility};

require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsOption']['template_main'] = 'extcal_post.tpl';
require_once __DIR__ . '/header.php';

$helper  = Helper::getInstance();
$eventId = Request::getInt('event_id', 0, 'POST');
$catId   = Request::getInt('cat_id', 0, 'POST');
if ('POST' !== Request::getMethod()
    || !$permHandler->isAllowed($xoopsUser, 'extcal_cat_submit', $catId) && !($eventId > 0 && $eventHandler->mayChange($eventId, $catId))
    || $eventId > 0 && !$eventHandler->mayChange($eventId)) {
    redirect_header('calendar.php', 3, _NOPERM);
}

$data = [
    'cat_id'         => $catId,
    'event_nbmember' => max(0, Request::getInt('event_nbmember', 0, 'POST')),
    'event_location' => Request::getInt('event_location', 0, 'POST'),
    'event_start'    => Request::getArray('event_start', [], 'POST'),
    'event_end'      => Request::getArray('event_end', [], 'POST'),
    'have_end'       => Request::getInt('have_end', 0, 'POST'),
    'dohtml'         => (int)$helper->getConfig('allow_html'),
];
foreach (['event_title', 'event_desc', 'event_contact', 'event_url', 'event_email', 'event_address', 'event_price', 'event_organisateur', 'event_icone'] as $name) {
    $data[$name] = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

if (Request::hasVar('form_preview', 'POST')) {
    $data['event_approved'] = 1;
    $data['event_picture1'] = Utility::uploadedPictureName($_POST['file1'] ?? '');
    $data['event_picture2'] = Utility::uploadedPictureName($_POST['file2'] ?? '');
    $data['event_id']       = $eventId;
    $event = $eventHandler->objectToArray($eventHandler->createEventForPreview($data), ['cat_id'], 'p');
    $eventHandler->formatEventDate($event, $helper->getConfig('event_date_event'));
    $xoopsTpl->assign('event', $event);
    $xoopsTpl->assign('preview', true);

    $raw = array_merge($data, ['event_start' => $event['event_start'], 'event_end' => $event['event_end']]);
    foreach (['event_title', 'event_desc', 'event_contact', 'event_url', 'event_email', 'event_address', 'event_price', 'event_organisateur', 'event_icone'] as $name) {
        $raw[$name] = htmlspecialchars($raw[$name], ENT_QUOTES);
    }
    $xoopsTpl->assign('formBody', $eventHandler->getEventForm('user', 'preview', $raw)->render());
    $xoTheme->addStylesheet('modules/extcal/assets/css/extcal.css');
    require_once XOOPS_ROOT_PATH . '/footer.php';
    exit;
}

if (!$GLOBALS['xoopsSecurity']->check()) {
    redirect_header('calendar.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
}
if ('' === trim($data['event_title'])) {
    redirect_header('view_new-event.php', 3, _MD_EXTCAL_TITLE);
}
Utility::loadImg($_POST, $data['event_picture1'], $data['event_picture2']);
$approve                = $permHandler->isAllowed($xoopsUser, 'extcal_cat_autoapprove', $catId);
$data['event_approved'] = $approve ? 1 : 0;
$message                = $approve ? _MD_EXTCAL_EVENT_CREATED : _MD_EXTCAL_EVENT_PENDING;

if ($eventId > 0) {
    $eventHandler->modifyEvent($eventId, $data);
    $fileHandler->updateEventFile($eventId);
    $fileHandler->createFile($eventId);
    redirect_header($approve ? 'event.php?event=' . $eventId : 'calendar.php', 3, $approve ? _MD_EXTCAL_EVENT_UPDATED : _MD_EXTCAL_EVENT_PENDING, false);
}

$data['event_submitter']  = $xoopsUser ? $xoopsUser->getVar('uid') : 0;
$data['event_submitdate'] = time();
if (!$eventHandler->createEvent($data)) {
    redirect_header('view_new-event.php', 3, _ERRORS);
}
$newId = (int)$eventHandler->getInsertId();
$fileHandler->createFile($newId);

/** @var \XoopsNotificationHandler $notificationHandler */
$notificationHandler = xoops_getHandler('notification');
$tags                = ['EVENT_TITLE' => $data['event_title']];
$notificationHandler->triggerEvent('global', 0, $approve ? 'new_event' : 'new_event_pending', $tags);
if ($approve) {
    $category = $categoryHandler->getCat($catId, true);
    $notificationHandler->triggerEvent('cat', $catId, 'new_event_cat', $tags + ['CAT_NAME' => $category ? $category->getVar('cat_name') : '']);
}
redirect_header($approve ? 'event.php?event=' . $newId : 'calendar.php', 3, $message, false);
