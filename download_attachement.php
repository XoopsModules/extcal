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
 * A file that belongs to an event
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\Helper;

require_once __DIR__ . '/preloads/autoloader.php';
require_once __DIR__ . '/include/constantes.php';
$helper = Helper::getInstance();
$fileId = Request::getInt('file', 0, 'GET');
$file   = $fileId > 0 ? $helper->getHandler(_EXTCAL_CLN_FILE)->getFile($fileId) : null;
$path   = $file && !$file->isNew() ? XOOPS_ROOT_PATH . '/uploads/extcal/' . basename((string)$file->getVar('file_name', 'n')) : '';
if ('' === $path || !$file->getVar('file_approved') || !is_file($path) || !$helper->getHandler(_EXTCAL_CLN_EVENT)->getEvent((int)$file->getVar('event_id'))) {
    redirect_header('calendar.php', 3, _NOPERM);
}
$GLOBALS['xoopsLogger']->activated = false;
while (ob_get_level()) {
    ob_end_clean();
}
$name = (string)preg_replace('/[^\w.\- ]+/u', '_', (string)$file->getVar('file_nicename', 'n'));
header('Content-Type: application/octet-stream');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
header("Content-Disposition: attachment; filename=\"file\"; filename*=UTF-8\'\'" . rawurlencode($name));
readfile($path);
