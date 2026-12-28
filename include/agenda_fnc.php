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
 * The tabs above the form and the search page
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use XoopsModules\Extcal\Helper;

require_once __DIR__ . '/constantes.php';

/**
 * @return array<int, array{href: string, name: string, current: bool}>
 */
function getNavBarTabs(string $current = ''): array
{
    $helper = Helper::getInstance();
    $tabs   = [
        'calendar'          => ['calendar.php', _MD_EXTCAL_NAV_CALENDAR],
        _EXTCAL_NAV_SEARCH  => ['view_search.php', _MD_EXTCAL_NAV_SEARCH],
    ];
    if ($helper->getHandler(_EXTCAL_CLN_CAT)->haveSubmitRight($GLOBALS['xoopsUser'] ?? null)) {
        $tabs[_EXTCAL_NAV_NEW_EVENT] = ['view_new-event.php', _MD_EXTCAL_NAV_NEW_EVENT];
    }
    $list = [];
    foreach ($tabs as $key => [$href, $name]) {
        $list[] = ['href' => $href, 'name' => $name, 'current' => $key === $current];
    }

    return $list;
}
