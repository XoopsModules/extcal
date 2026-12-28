<?php
/*
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

/**
 * Recurrence regression check for eXtCal (CLI only, boots the live site).
 *
 *   php htdocs/modules/extcal/tests/recurrence-check.php
 *
 * Prints "extcal recurrence check passed (N assertions)" and exits 0, or lists the
 * failures and exits 1. The XOOPS error page exits 0, so never trust the exit code
 * alone: look for the pass line.
 *
 * Covers the strict-types regressions found 2026-10-15/16:
 *  - yearly rules only matched in the first year (string month vs int month);
 *  - the month checkbox never re-rendered as checked (int option key vs string value);
 *  - checkDate() / getRecurRules() TypeError on a missing posted date;
 *  - getRecurEnd() TypeError on the '' intervals of unselected frequencies;
 *  - getOccurTS() passed a string day to mktime().
 *
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use XoopsModules\Extcal\EventHandler;
use XoopsModules\Extcal\Form\FormRRuleCheckBox;
use XoopsModules\Extcal\Helper;

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require dirname(__DIR__, 3) . '/mainfile.php';
require_once dirname(__DIR__) . '/include/constantes.php';
xoops_load('XoopsFormLoader');
$GLOBALS['xoopsLogger']->activated = false;
date_default_timezone_set('UTC');

$failures   = [];
$assertions = 0;
$check      = static function (bool $ok, string $message) use (&$failures, &$assertions): void {
    ++$assertions;
    if (!$ok) {
        $failures[] = $message;
    }
};

try {
    /** @var EventHandler $handler */
    $handler = Helper::getInstance()->getHandler(_EXTCAL_CLN_EVENT);

    // --- yearly expansion must keep matching after the first year -------------------
    $start = mktime(9, 0, 0, 11, 12, 2026);
    $event = [
        'event_recur_start' => $start,
        'event_start'       => $start,
        'event_end'         => $start + 3600,
        'event_recur_rules' => 'yearly|5|2MO|11',
    ];
    $inMonth = static function (int $month, int $year) use ($handler, $event): array {
        $from = mktime(0, 0, 0, $month, 1, $year);
        $to   = mktime(23, 59, 59, $month + 1, 0, $year);

        return $handler->getRecurEventToDisplay($event, $from, $to);
    };
    $nov2027 = $inMonth(11, 2027);
    $check(1 === count($nov2027), 'yearly rule: expected one occurrence in Nov 2027, got ' . count($nov2027));
    $check(
        isset($nov2027[0]) && '2027-11-08 09:00' === date('Y-m-d H:i', $nov2027[0]['event_start']),
        'yearly rule: Nov 2027 occurrence should be the 2nd Monday at 09:00, got ' . (isset($nov2027[0]) ? date('Y-m-d H:i', $nov2027[0]['event_start']) : 'none')
    );
    $check(1 === count($inMonth(11, 2030)), 'yearly rule: 5th year (Nov 2030) must still occur');
    $check(0 === count($inMonth(10, 2027)), 'yearly rule: a month outside the rule (Oct 2027) must not occur');
    $check(0 === count($inMonth(11, 2031)), 'yearly rule: beyond the interval (Nov 2031) must not occur');

    // --- weekly expansion: start-of-week arithmetic must not pass date() strings ------
    $weekly = $event;
    $weekly['event_recur_rules'] = 'weekly|4|MO';
    $week = $handler->getRecurEventToDisplay($weekly, mktime(0, 0, 0, 11, 16, 2026), mktime(23, 59, 59, 11, 22, 2026));
    $check(1 === count($week), 'weekly rule: expected one occurrence in the week of 2026-11-16, got ' . count($week));
    $check(
        isset($week[0]) && '2026-11-16 09:00' === date('Y-m-d H:i', $week[0]['event_start']),
        'weekly rule: occurrence should be Monday 2026-11-16 09:00, got ' . (isset($week[0]) ? date('Y-m-d H:i', $week[0]['event_start']) : 'none')
    );

    // --- month checkbox must re-render the saved month as checked ---------------------
    $box = new FormRRuleCheckBox('', 'rrule_yearly_bymonths', ['11']);
    for ($m = 1; $m <= 12; ++$m) {
        $box->addOption((string) $m, 'M' . $m);
    }
    $html = $box->render();
    $check(str_contains($html, "value='11' checked"), 'checkbox: saved month 11 must render checked');
    $check(!str_contains($html, "value='10' checked"), 'checkbox: month 10 must not render checked');

    // --- checkDate(): posted arrays, with and without a date --------------------------
    $data = ['event_start' => ['date' => '11/12/2026', 'time' => '32400'], 'event_end' => ['date' => '11/12/2026', 'time' => '36000'], 'have_end' => 1];
    $handler->checkDate($data);
    $check(mktime(9, 0, 0, 11, 12, 2026) === $data['event_start'], 'checkDate: start from posted date + time');
    $check(mktime(10, 0, 0, 11, 12, 2026) === $data['event_end'], 'checkDate: end from posted date + time');

    $data = ['event_start' => ['time' => '3600'], 'event_end' => [], 'have_end' => 0];
    $handler->checkDate($data);
    $check(strtotime('today') + 3600 === $data['event_start'], 'checkDate: missing date falls back to today');
    $check($data['event_end'] === $data['event_start'], 'checkDate: no end date means end = start');

    // --- getRecurEnd(): unselected frequencies post '' intervals ----------------------
    $parm = [
        'rrule_freq'             => 'yearly',
        'rrule_daily_interval'   => '',
        'rrule_weekly_interval'  => '',
        'rrule_monthly_interval' => '',
        'rrule_yearly_interval'  => '',
    ];
    $recur = ['event_start' => $start, 'event_recur_start' => $start];
    $check($start - 1 === $handler->getRecurEnd($recur, $parm), 'getRecurEnd: empty yearly interval must not throw and counts as 0');
    $parm['rrule_yearly_interval'] = '5';
    $check($start + (5 * 32140800) - 1 === $handler->getRecurEnd($recur, $parm), 'getRecurEnd: yearly interval 5');
    $parm['rrule_freq'] = 'weekly';
    $check(is_int($handler->getRecurEnd($recur, $parm)), 'getRecurEnd: weekly with empty interval must not throw');
    $check(0 === $handler->getRecurEnd($recur, ['rrule_freq' => 'none']), 'getRecurEnd: non-recurring returns 0');

    // --- getRecurRules(): yearly rule derives the day from the posted date ------------
    $rules = $handler->getRecurRules([
        'rrule_freq'            => 'yearly',
        'rrule_yearly_interval' => '5',
        'rrule_yearly_byday'    => '',
        'rrule_yearly_bymonths' => ['11'],
        'event_start'           => ['date' => '11/12/2026', 'time' => '0'],
    ]);
    $check('yearly|5|12|11' === $rules, 'getRecurRules: yearly with empty byday, got ' . $rules);

    // --- getOccurTS(): month-day codes carry a string day -----------------------------
    $check(mktime(0, 0, 0, 11, 15, 2027) === $handler->getOccurTS(11, 2027, 'MD15'), 'getOccurTS: MD15 must cast the day');
    $check(mktime(0, 0, 0, 11, 8, 2027) === $handler->getOccurTS(11, 2027, '2MO'), 'getOccurTS: 2nd Monday of Nov 2027 is the 8th');
} catch (\Throwable $e) {
    $failures[] = get_class($e) . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine();
}

if ([] !== $failures) {
    echo "extcal recurrence check FAILED\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "extcal recurrence check passed ({$assertions} assertions)\n";
exit(0);
