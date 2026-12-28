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
 * The calendar: month, week, day, list and year in one page
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;
use XoopsModules\Extcal\{Agenda, Helper, Time};

require_once __DIR__ . '/include/constantes.php';
$GLOBALS['xoopsOption']['template_main'] = 'extcal_calendar.tpl';
require_once __DIR__ . '/header.php';

$helper = Helper::getInstance();
$agenda = new Agenda($helper);
$views  = ['month' => 'dayGridMonth', 'week' => 'timeGridWeek', 'day' => 'timeGridDay', 'list' => 'listMonth', 'year' => 'multiMonthYear'];
$view   = Request::getCmd('view', '', 'GET');
$chosen = isset($views[$view]);
if (!$chosen) {
    // the setting holds the name of a page of version 2
    $view = match ((string)$helper->getConfig('start_page')) {
        'view_calendar-week.php', 'view_agenda-week.php' => 'week',
        'view_day.php', 'view_agenda-day.php'            => 'day',
        'view_month.php', 'view_week.php'                => 'list',
        'view_year.php'                                  => 'year',
        default                                          => 'month',
    };
}
$date   = Request::getString('date', '', 'GET');
$now    = (int)xoops_getUserTimestamp(time(), Time::getHandler()->getUserTimeZone($agenda->user()));
$date   = preg_match('/^\d{4}-\d\d-\d\d$/', $date) && strtotime($date) ? $date : date('Y-m-d', $now);
$cat    = Request::getInt('cat', 0, 'GET');

// the same month as a list: for search engines, for browsers without scripts, and until the calendar is ready
$month = new \DateTimeImmutable(substr($date, 0, 7) . '-01');
$days  = [];
foreach ($agenda->between($month->getTimestamp(), $month->modify('+1 month')->getTimestamp() - 1, $cat ? [$cat] : []) as $event) {
    $days[formatTimestamp($event['start'], 's', '0')][] = [
        'title' => htmlspecialchars($event['title'], ENT_QUOTES),
        'url'   => htmlspecialchars($event['url'], ENT_QUOTES),
        'time'  => $event['allDay'] ? '' : date('H:i', $event['start']),
        'place' => htmlspecialchars($event['place'], ENT_QUOTES),
        'color' => $event['color'],
        'icon'  => $event['icon'],
    ];
}
$address = XOOPS_URL . '/modules/extcal/calendar.php?view=list' . ($cat ? '&amp;cat=' . $cat : '') . '&amp;date=';
$locale  = strtolower(str_replace('_', '-', _LANGCODE));
foreach ([$locale, strtok($locale, '-')] as $code) {
    $localeFile = is_file(__DIR__ . '/assets/vendor/fullcalendar/locales/' . basename((string)$code) . '.js') ? basename((string)$code) : '';
    if ('' !== $localeFile) {
        break;
    }
}
$feed = XOOPS_URL . '/modules/extcal/ical.php' . ($cat ? '?cat=' . $cat : '');

$xoopsTpl->assign('days', $days);
$xoopsTpl->assign('monthName', Time::getHandler()->getFormatedDate('F Y', $month->getTimestamp()));
$xoopsTpl->assign('previous', $address . $month->modify('-1 month')->format('Y-m-d'));
$xoopsTpl->assign('next', $address . $month->modify('+1 month')->format('Y-m-d'));
$xoopsTpl->assign('categories', $agenda->categories());
$xoopsTpl->assign('cat', $cat);
$xoopsTpl->assign('feed', $feed);
$xoopsTpl->assign('feedApp', preg_replace('#^https?:#', 'webcal:', $feed));
$xoopsTpl->assign('feedGoogle', 'https://calendar.google.com/calendar/r?cid=' . rawurlencode(preg_replace('#^https?:#', 'webcal:', $feed)));
$xoopsTpl->assign('maySubmit', $helper->getHandler(_EXTCAL_CLN_CAT)->haveSubmitRight($agenda->user()));
$xoopsTpl->assign('settings', htmlspecialchars(json_encode([
    'view'     => $views[$view] ?? 'dayGridMonth',
    'chosen'   => $chosen,
    'names'    => array_flip($views),
    'date'     => $date,
    'now'      => date('Y-m-d\TH:i:s', $now),
    'firstDay' => (int)$helper->getConfig('week_start_day'),
    'locale'   => $localeFile,
    'feed'     => XOOPS_URL . '/modules/extcal/events.php',
    'failed'   => _MD_EXTCAL_LOAD_FAILED,
], JSON_THROW_ON_ERROR), ENT_QUOTES));
$xoopsTpl->assign('xoops_pagetitle', $helper->getModule()->getVar('name') . ' - ' . Time::getHandler()->getFormatedDate('F Y', $month->getTimestamp()));

$xoTheme->addStylesheet('modules/extcal/assets/vendor/fullcalendar/fullcalendar.css');
$xoTheme->addStylesheet('modules/extcal/assets/css/extcal.css');
$xoTheme->addScript('modules/extcal/assets/vendor/fullcalendar/fullcalendar.min.js', ['defer' => 'defer']);
$xoTheme->addScript('modules/extcal/assets/vendor/fullcalendar/theme.min.js', ['defer' => 'defer']);
if ('' !== $localeFile) {
    $xoTheme->addScript('modules/extcal/assets/vendor/fullcalendar/locales/' . $localeFile . '.js', ['defer' => 'defer']);
}
$xoTheme->addScript('modules/extcal/assets/js/extcal.js', ['defer' => 'defer']);

require_once XOOPS_ROOT_PATH . '/footer.php';
