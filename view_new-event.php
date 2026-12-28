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
 * The form for a new event, for changing one and for a copy
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\Helper;

require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsOption']['template_main'] = 'extcal_form.tpl';
require_once __DIR__ . '/header.php';

$eventId = Request::getInt('event', 0, 'GET');
$action  = 'clone' === Request::getCmd('action', 'edit', 'GET') ? 'clone' : 'edit';
if ($eventId > 0 && 'edit' === $action ? !$eventHandler->mayChange($eventId) : !$permHandler->getAuthorizedCat($xoopsUser, 'extcal_cat_submit')) {
    redirect_header('calendar.php', 3, _NOPERM);
}
$form = $eventId > 0 ? $eventHandler->getEventForm('user', $action, ['event_id' => $eventId]) : $eventHandler->getEventForm();
if (!$form) {
    redirect_header('calendar.php', 3, _NOPERM);
}
$xoopsTpl->assign('xoops_pagetitle', _MD_EXTCAL_NAV_NEW_EVENT);
$xoopsTpl->assign('formEdit', $form->render());
$xoopsTpl->assign('tNavBar', getNavBarTabs(_EXTCAL_NAV_NEW_EVENT));
$xoTheme->addStylesheet('modules/extcal/assets/css/extcal.css');
require_once XOOPS_ROOT_PATH . '/footer.php';
