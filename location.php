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
 * A place and what happens there
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Agenda, Helper};

require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsOption']['template_main'] = 'extcal_place.tpl';
require_once __DIR__ . '/header.php';

$helper  = Helper::getInstance();
$placeId = Request::getInt('location_id', 0, 'GET');
$place   = $placeId > 0 ? $locationHandler->get($placeId) : null;
if (!$place || $place->isNew()) {
    redirect_header('calendar.php', 3, _NOPERM);
}
$agenda = new Agenda($helper);
$user   = $agenda->user();
$ids    = [];
foreach ($eventHandler->getObjects(new \Criteria('event_location', $placeId)) as $event) {
    $ids[] = (int)$event->getVar('event_id');
}
$events = [];
foreach ($ids ? $agenda->between(time(), strtotime('+1 year')) : [] as $event) {
    if (in_array($event['id'], $ids, true) && count($events) < 20) {
        $events[] = [
            'title' => htmlspecialchars($event['title'], ENT_QUOTES),
            'url'   => htmlspecialchars($event['url'], ENT_QUOTES),
            'date'  => $timeHandler->getFormatedDate($helper->getConfig('event_date_event'), $event['start']),
            'color' => $event['color'],
        ];
    }
}
$xoopsTpl->assign('place', $locationHandler->objectToArray($place));
$xoopsTpl->assign('events', $events);
$xoopsTpl->assign('mayEdit', $user && $user->isAdmin($helper->getModule()->getVar('mid')));
$xoopsTpl->assign('xoops_pagetitle', $place->getVar('nom'));
$xoTheme->addStylesheet('modules/extcal/assets/css/extcal.css');
require_once XOOPS_ROOT_PATH . '/footer.php';
