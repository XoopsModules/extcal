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

require_once dirname(dirname(__DIR__)) . '/mainfile.php';
$com_itemid = Request::getInt('com_itemid', 0, 'GET');
if ($com_itemid > 0) {
    require_once __DIR__ . '/preloads/autoloader.php';
    require_once __DIR__ . '/include/constantes.php';
    // only for an event that the visitor may see
    $event = Helper::getInstance()->getHandler(_EXTCAL_CLN_EVENT)->getEvent($com_itemid);
    if (!$event) {
        redirect_header('index.php', 3, _NOPERM);
    }
    $com_replytitle = $event->getVar('event_title', 'n');
    $com_replytext  = $event->getVar('event_desc');
    require_once XOOPS_ROOT_PATH . '/include/comment_new.php';
}
