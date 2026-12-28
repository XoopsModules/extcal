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
 * Block: the next events
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use XoopsModules\Extcal\{Agenda, Helper};

require_once \dirname(__DIR__) . '/preloads/autoloader.php';
require_once \dirname(__DIR__) . '/include/constantes.php';
require_once \dirname(__DIR__) . '/include/block_fnc.php';

function bExtcalUpcomingShow($options): array
{
    $options = array_values((array)$options);
    $now    = extcalBlockNow();
    $events = (new Agenda(Helper::getInstance()))->between($now, $now + 86400 * max(1, (int)($options[2] ?? 30)), extcalBlockCategories($options, 3));

    return extcalBlockRows($events, (int)($options[0] ?? 5), (int)($options[1] ?? 25));
}

function bExtcalUpcomingEdit($options): string
{
    return extcalBlockForm((array)$options, true);
}
