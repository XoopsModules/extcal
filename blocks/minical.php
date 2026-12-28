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
 * Block: the small calendar of a month
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use XoopsModules\Extcal\{Agenda, Helper, MonthGrid, Time};

require_once \dirname(__DIR__) . '/preloads/autoloader.php';
require_once \dirname(__DIR__) . '/include/constantes.php';

/**
 * Month (-1, 0, 1), link to the form, categories. Version 2 stored these after settings for a picture show and a clock.
 *
 * @return array{offset: int, link: int, categories: int[]}
 */
function extcalMinicalSettings(array $options): array
{
    $options = array_values($options);
    if (count($options) > 9) {
        // the choice of categories had no effect in version 2, so all stay visible
        $options = [$options[7], $options[8], 0];
    }
    $categories = array_map('intval', array_slice($options, 2));

    return [
        'offset'     => max(-12, min(12, (int)($options[0] ?? 0))),
        'link'       => (int)($options[1] ?? 1),
        'categories' => in_array(0, $categories, true) ? [] : $categories,
    ];
}

function bExtcalMinicalShow($options): array
{
    $settings = extcalMinicalSettings((array)$options);
    $helper   = Helper::getInstance();
    $helper->loadLanguage('main');
    $agenda  = new Agenda($helper);
    $now     = (int)xoops_getUserTimestamp(time(), Time::getHandler()->getUserTimeZone($agenda->user()));
    $month   = (new \DateTimeImmutable(date('Y-m-01', $now)))->modify($settings['offset'] . ' months');
    $events  = [];
    $address = XOOPS_URL . '/modules/extcal/calendar.php?view=';
    foreach ($agenda->between($month->getTimestamp(), $month->modify('+1 month')->getTimestamp() - 1, $settings['categories']) as $event) {
        $last = min($event['end'], $month->modify('+1 month')->getTimestamp() - 1);
        for ($day = max($event['start'], $month->getTimestamp()); date('Y-m-d', $day) <= date('Y-m-d', $last); $day = strtotime('+1 day', $day)) {
            $events[date('Y-m-d', $day)][] = $event;
        }
    }
    $weeks = MonthGrid::weeks((int)$month->format('Y'), (int)$month->format('n'), (int)$helper->getConfig('week_start_day'), date('Y-m-d', $now));
    foreach ($weeks as &$week) {
        foreach ($week as &$day) {
            $found        = $day['inside'] ? ($events[$day['date']] ?? []) : [];
            $day['color'] = $found[0]['color'] ?? '';
            $day['title'] = htmlspecialchars(implode(', ', array_unique(array_column($found, 'title'))), ENT_QUOTES);
            $day['url']   = $found ? $address . 'day&amp;date=' . $day['date'] : '';
        }
    }
    unset($week, $day);
    $names = [];
    for ($i = 0; $i < 7; ++$i) {
        $name    = Time::getHandler()->getDayName(($i + (int)$helper->getConfig('week_start_day')) % 7);
        $names[] = ['short' => mb_substr($name, 0, 2), 'full' => $name];
    }
    $GLOBALS['xoTheme']?->addStylesheet('modules/extcal/assets/css/extcal.css');

    return [
        'month'  => Time::getHandler()->getFormatedDate('F Y', $month->getTimestamp()),
        'url'    => $address . 'month&amp;date=' . $month->format('Y-m-d'),
        'names'  => $names,
        'weeks'  => $weeks,
        'submit' => $settings['link'] && $helper->getHandler(_EXTCAL_CLN_CAT)->haveSubmitRight($agenda->user()) ? XOOPS_URL . '/modules/extcal/view_new-event.php' : '',
        'text'   => _MB_EXTCAL_SUBMIT_LINK_TEXT,
    ];
}

function bExtcalMinicalEdit($options): string
{
    $settings = extcalMinicalSettings((array)$options);
    $month    = new \XoopsFormSelect('', 'options[0]', $settings['offset']);
    $month->addOptionArray([-1 => _MB_EXTCAL_PREVIEW, 0 => _MB_EXTCAL_CURRENT, 1 => _MB_EXTCAL_NEXT]);
    $link = new \XoopsFormRadioYN('', 'options[1]', $settings['link']);
    $cats = new \XoopsFormSelect('', 'options[]', $settings['categories'] ?: [0], 6, true);
    $cats->addOption(0, _MB_EXTCAL_ALL_CAT);
    foreach (Helper::getInstance()->getHandler(_EXTCAL_CLN_CAT)->getAllCat($GLOBALS['xoopsUser'] ?? null, 'all') as $category) {
        $cats->addOption($category->getVar('cat_id'), $category->getVar('cat_name'));
    }

    return '<p>' . _MB_EXTCAL_DISPLAY_MONTH . ' ' . $month->render() . '</p><p>' . _MB_EXTCAL_DISPLAY_SUBMIT_LINK . ' ' . $link->render() . '</p><p>' . _MB_EXTCAL_CAT_TO_USE . '<br>' . $cats->render() . '</p>';
}
