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
 * Leads an address of version 2 (year, month, day, cat) to the calendar page
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Request;

require_once \dirname(__DIR__) . '/include/constantes.php';
$year  = Request::getInt('year', (int)date('Y'), 'GET');
$month = max(1, min(12, Request::getInt('month', Request::hasVar('year', 'GET') ? 1 : (int)date('n'), 'GET')));
$day   = Request::getInt('day', Request::hasVar('month', 'GET') || Request::hasVar('year', 'GET') ? 1 : (int)date('j'), 'GET');
$year  = $year >= 1970 && $year <= 2100 ? $year : (int)date('Y');
$cat   = Request::getInt('cat', 0, 'GET');
$query = ['view' => $extcalView ?? 'month', 'date' => date('Y-m-d', (int)mktime(0, 0, 0, $month, max(1, min(31, $day)), $year))];
header('Location: calendar.php?' . http_build_query($cat ? $query + ['cat' => $cat] : $query), true, 301);
