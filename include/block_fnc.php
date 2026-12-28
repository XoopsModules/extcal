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
 * What the blocks with a list of events have in common
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use XoopsModules\Extcal\{Helper, Time};

/**
 * @param array<int, array<string, mixed>> $events from Agenda::between()
 *
 * @return array<int, array<string, mixed>>
 */
function extcalBlockRows(array $events, int $number, int $length): array
{
    $pattern = Time::dayFormat();
    $rows    = [];
    foreach (array_slice($events, 0, max(1, $number)) as $event) {
        $title  = mb_strlen($event['title']) > max(5, $length) ? mb_substr($event['title'], 0, max(5, $length) - 1) . '…' : $event['title'];
        $rows[] = [
            'event_id'             => $event['id'],
            'event_title'          => htmlspecialchars($title, ENT_QUOTES),
            'url'                  => htmlspecialchars($event['url'], ENT_QUOTES),
            'color'                => $event['color'],
            'icon'                 => $event['icon'],
            'category'             => htmlspecialchars($event['category'], ENT_QUOTES),
            'formated_event_start' => Time::getHandler()->getFormatedDate($pattern, $event['start']),
            'formated_event_end'   => Time::getHandler()->getFormatedDate($pattern, $event['end']),
        ];
    }

    return $rows;
}

/**
 * The chosen categories; empty for all.
 *
 * @return int[]
 */
function extcalBlockCategories(array $options, int $from): array
{
    $categories = array_map('intval', array_slice(array_values($options), $from));

    return in_array(0, $categories, true) ? [] : $categories;
}

/**
 * The time of the visitor now.
 */
function extcalBlockNow(): int
{
    return (int)xoops_getUserTimestamp(time(), Time::getHandler()->getUserTimeZone($GLOBALS['xoopsUser'] ?? null));
}

/**
 * The settings: number of events, length of a title, days to look ahead (not in every block), categories.
 */
function extcalBlockForm(array $options, bool $withDays): string
{
    $options = array_values($options);
    $labels  = [[_MB_EXTCAL_DISPLAY, _MB_EXTCAL_EVENT], [_MB_EXTCAL_TITLE_LENGTH, '']];
    if ($withDays) {
        $labels[] = [_MB_EXTCAL_UPCOMING_DAYS, ''];
    }
    $form = '';
    foreach ($labels as $i => [$before, $after]) {
        $form .= '<p><label>' . $before . ' <input type="number" min="1" name="options[' . $i . ']" value="' . (int)($options[$i] ?? 5) . '"></label> ' . $after . '</p>';
    }
    $cats = new \XoopsFormSelect('', 'options[]', extcalBlockCategories($options, count($labels)) ?: [0], 6, true);
    $cats->addOption(0, _MB_EXTCAL_ALL_CAT);
    foreach (Helper::getInstance()->getHandler(_EXTCAL_CLN_CAT)->getAllCat($GLOBALS['xoopsUser'] ?? null, 'all') as $category) {
        $cats->addOption($category->getVar('cat_id'), $category->getVar('cat_name'));
    }

    return $form . '<p>' . _MB_EXTCAL_CAT_TO_USE . '<br>' . $cats->render() . '</p>';
}
