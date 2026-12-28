<?php declare(strict_types=1);

namespace XoopsModules\Extcal;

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
 * The weeks of a month for the small calendar.
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */
final class MonthGrid
{
    /**
     * @param int $weekStart 0 for Sunday, 1 for Monday
     *
     * @return array<int, array<int, array{date: string, day: int, inside: bool, today: bool}>>
     */
    public static function weeks(int $year, int $month, int $weekStart, string $today): array
    {
        $first = (new \DateTimeImmutable())->setDate($year, $month, 1)->setTime(0, 0);
        $day   = $first->modify('-' . (((int)$first->format('w') - $weekStart + 7) % 7) . ' days');
        $weeks = [];
        do {
            $week = [];
            for ($i = 0; $i < 7; ++$i) {
                $date   = $day->format('Y-m-d');
                $week[] = ['date' => $date, 'day' => (int)$day->format('j'), 'inside' => $day->format('Ym') === $first->format('Ym'), 'today' => $date === $today];
                $day    = $day->modify('+1 day');
            }
            $weeks[] = $week;
        } while ($day->format('Ym') === $first->format('Ym'));

        return $weeks;
    }
}
