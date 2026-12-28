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
 * The dates of a repeated event.
 *
 * A rule is stored as one line: daily|10, weekly|8|MO|TH, monthly|6|2TU, monthly|6|MD15, yearly|3|1SU|5|9.
 * The number says how long the event is repeated, in days, weeks, months or years.
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */
final class Recurrence
{
    private const DAYS = ['SU' => 'sunday', 'MO' => 'monday', 'TU' => 'tuesday', 'WE' => 'wednesday', 'TH' => 'thursday', 'FR' => 'friday', 'SA' => 'saturday'];
    private const RANK = ['1' => 'first', '2' => 'second', '3' => 'third', '4' => 'fourth', '-1' => 'last'];

    private string $kind;
    private int $count;
    /** @var string[] */
    private array $parts;
    private \DateTimeImmutable $first;

    /**
     * @param int $start     the first date and time
     * @param int $weekStart 0 for Sunday, 1 for Monday
     */
    public function __construct(string $rule, int $start, private readonly int $weekStart = 1)
    {
        $parts       = \explode('|', $rule);
        $this->kind  = (string)\array_shift($parts);
        $this->count = (int)\array_shift($parts) ?: (['daily' => 54, 'weekly' => 54, 'monthly' => 100, 'yearly' => 10][$this->kind] ?? 0);
        $this->parts = \array_values(\array_filter($parts, static fn(string $part): bool => '' !== $part));
        $this->first = (new \DateTimeImmutable())->setTimestamp($start);
    }

    /**
     * The starts between two moments, for an event of the given length.
     *
     * @return int[]
     */
    public function between(int $from, int $to, int $length = 0): array
    {
        $starts = [];
        foreach ($this->dates() as $date) {
            $start = $date->getTimestamp();
            if ($start > $to) {
                break;
            }
            if ($start >= $this->first->getTimestamp() && $start + $length >= $from) {
                $starts[] = $start;
            }
        }

        return $starts;
    }

    /**
     * @return \Generator<\DateTimeImmutable> in order; days before the start may be among them
     */
    private function dates(): \Generator
    {
        switch ($this->kind) {
            case 'daily':
                for ($i = 0; $i < $this->count; ++$i) {
                    yield $this->first->modify("+$i days");
                }
                break;
            case 'weekly':
                $weekday = (int)$this->first->format('w');
                $monday  = $this->first->modify('-' . (($weekday - $this->weekStart + 7) % 7) . ' days');
                $wanted  = \array_map(static fn(string $day): int => (int)\array_search($day, \array_keys(self::DAYS), true), $this->parts) ?: [$weekday];
                for ($i = 0; $i < 7 * $this->count; ++$i) {
                    $date = $monday->modify("+$i days");
                    if (\in_array((int)$date->format('w'), $wanted, true)) {
                        yield $date;
                    }
                }
                break;
            case 'monthly':
                $month = $this->first->modify('first day of this month');
                for ($i = 0; $i < $this->count; ++$i) {
                    if ($date = $this->dayOf($month->modify("+$i months"), $this->parts[0] ?? '')) {
                        yield $date;
                    }
                }
                break;
            case 'yearly':
                $day    = $this->parts[0] ?? '';
                $months = \array_map('intval', \array_slice($this->parts, 1)) ?: [(int)$this->first->format('n')];
                \sort($months);
                for ($i = 0; $i < $this->count; ++$i) {
                    foreach ($months as $month) {
                        $begin = $this->first->setDate((int)$this->first->format('Y') + $i, $month, 1);
                        if ($date = $this->dayOf($begin, $day)) {
                            yield $date;
                        }
                    }
                }
                break;
        }
    }

    /**
     * The day a code means in a month: 2TU is the second Tuesday, MD15 or 15 the 15th.
     * Null when the month has no such day, for example the 31st of April.
     */
    private function dayOf(\DateTimeImmutable $month, string $code): ?\DateTimeImmutable
    {
        if (\preg_match('/^(-1|[1-4])(SU|MO|TU|WE|TH|FR|SA)$/', $code, $match)) {
            $time = $month->format('H:i:s');

            return $month->modify(self::RANK[$match[1]] . ' ' . self::DAYS[$match[2]] . ' of this month')->modify($time);
        }
        $day = (int)\ltrim($code, 'MD') ?: (int)$this->first->format('j');

        return $day <= (int)$month->format('t') ? $month->setDate((int)$month->format('Y'), (int)$month->format('n'), $day) : null;
    }
}
