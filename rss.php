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
 * The next events as RSS
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Agenda, Helper};

require_once __DIR__ . '/preloads/autoloader.php';
require_once __DIR__ . '/include/constantes.php';
require_once XOOPS_ROOT_PATH . '/class/template.php';
$GLOBALS['xoopsLogger']->activated = false;

$helper = Helper::getInstance();
$cat    = Request::getInt('cat', 0, 'GET');
$plain  = static fn(string $text): string => htmlspecialchars(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_XML1, 'UTF-8');
$tpl    = new \XoopsTpl();
$tpl->assign([
    'channel_title'     => $plain((string)$GLOBALS['xoopsConfig']['sitename']),
    'channel_link'      => XOOPS_URL . '/',
    'channel_desc'      => $plain((string)$GLOBALS['xoopsConfig']['slogan']),
    'channel_lastbuild' => gmdate('r'),
    'channel_language'  => _LANGCODE,
    'image_url'         => XOOPS_URL . '/modules/extcal/assets/images/logoModule.png',
]);
$events = (new Agenda($helper))->between(time(), strtotime('+1 year'), $cat ? [$cat] : [], 0, true);
foreach (array_slice($events, 0, max(1, (int)$helper->getConfig('rss_nb_event'))) as $event) {
    $tpl->append('items', [
        'title'       => $plain($event['title']),
        'link'        => $plain($event['url']),
        'pubdate'     => gmdate('r', $event['start']),
        'description' => $plain($event['text']),
    ]);
}
header('Content-Type: application/rss+xml; charset=utf-8');
$tpl->display('db:extcal_rss.tpl');
