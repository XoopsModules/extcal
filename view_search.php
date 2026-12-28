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
 * Search events by words, category and time
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Agenda, Helper, Time};

require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsOption']['template_main'] = 'extcal_search_page.tpl';
require_once __DIR__ . '/header.php';

$helper = Helper::getInstance();
$agenda = new Agenda($helper);
$words  = mb_substr(trim(Request::getString('q', '', 'GET')), 0, 80);
$cat    = Request::getInt('cat', 0, 'GET');
$valid  = static fn(string $date, string $default): string => preg_match('/^(19|20)\d\d-\d\d-\d\d$/', $date) && strtotime($date) ? $date : $default;
$from   = $valid(Request::getString('from', '', 'GET'), date('Y-m-d'));
$to     = $valid(Request::getString('to', '', 'GET'), date('Y-m-d', strtotime('+1 year')));
$end    = min(strtotime('+1 day', strtotime($to)) - 1, strtotime('+10 years', strtotime($from)));

$needed = preg_split('/\s+/u', mb_strtolower($words), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$found  = [];
foreach ($agenda->between(strtotime($from), $end, $cat ? [$cat] : []) as $event) {
    $text = mb_strtolower($event['title'] . ' ' . $event['text'] . ' ' . $event['place'] . ' ' . $event['category']);
    foreach ($needed as $word) {
        if (!str_contains($text, $word)) {
            continue 2;
        }
    }
    $found[] = $event;
}
$rows = [];
foreach (array_slice($found, 0, 100) as $event) {
    $rows[] = [
        'title'    => htmlspecialchars($event['title'], ENT_QUOTES),
        'url'      => htmlspecialchars($event['url'], ENT_QUOTES),
        'date'     => $timeHandler->getFormatedDate(Time::momentFormat(), $event['start']),
        'place'    => htmlspecialchars($event['place'], ENT_QUOTES),
        'category' => htmlspecialchars($event['category'], ENT_QUOTES),
        'color'    => $event['color'],
        'icon'     => $event['icon'],
    ];
}
$xoopsTpl->assign('words', htmlspecialchars($words, ENT_QUOTES));
$xoopsTpl->assign('from', $from);
$xoopsTpl->assign('to', $to);
$xoopsTpl->assign('cat', $cat);
$xoopsTpl->assign('categories', $agenda->categories());
$xoopsTpl->assign('events', $rows);
$xoopsTpl->assign('found', sprintf(_MD_EXTCAL_EVENTS_FOUND, count($found)));
$xoopsTpl->assign('tNavBar', getNavBarTabs(_EXTCAL_NAV_SEARCH));
$xoopsTpl->assign('xoops_pagetitle', _MD_EXTCAL_NAV_SEARCH);
$xoTheme->addStylesheet('modules/extcal/assets/css/extcal.css');
require_once XOOPS_ROOT_PATH . '/footer.php';
