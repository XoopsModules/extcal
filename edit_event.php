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

// The form is on one page for new events and for changes
use Xmf\Request;

require_once dirname(dirname(__DIR__)) . '/mainfile.php';
$action = 'clone' === Request::getCmd('action', 'edit', 'GET') ? 'clone' : 'edit';
header('Location: ' . XOOPS_URL . '/modules/extcal/view_new-event.php?event=' . Request::getInt('event', 0, 'GET') . '&action=' . $action);
exit;
