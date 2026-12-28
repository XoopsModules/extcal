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
 * Block: the next events, sorted by category
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use XoopsModules\Extcal\{Agenda, Helper};

require_once \dirname(__DIR__) . '/preloads/autoloader.php';
require_once \dirname(__DIR__) . '/include/constantes.php';
require_once \dirname(__DIR__) . '/include/block_fnc.php';

function bExtcalUpcomingByCategoryShow($options): array
{
    $options = array_values((array)$options);
    $now    = extcalBlockNow();
    $events = (new Agenda(Helper::getInstance()))->between($now, strtotime('+1 year', $now), extcalBlockCategories($options, 2));
    $groups = [];
    foreach (extcalBlockRows($events, (int)($options[0] ?? 5), (int)($options[1] ?? 25)) as $row) {
        $groups[$row['category']]['name']     = $row['category'];
        $groups[$row['category']]['color']    = $row['color'];
        $groups[$row['category']]['events'][] = $row;
    }

    return array_values($groups);
}

function bExtcalUpcomingByCategoryEdit($options): string
{
    return extcalBlockForm((array)$options, false);
}
