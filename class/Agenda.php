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
 * The events of a period, with each date of a repeated event, as far as the visitor may see them.
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */
final class Agenda
{
    private EventHandler $events;
    /** @var array<int, array{name: string, color: string, ink: string, icon: string}> */
    private array $categories = [];
    /** @var array<int, string> */
    private array $places = [];

    public function __construct(private readonly Helper $helper)
    {
        $this->events = $helper->getHandler(\_EXTCAL_CLN_EVENT);
        foreach ($helper->getHandler(\_EXTCAL_CLN_CAT)->getAllCat($this->user()) as $category) {
            $color = \preg_match('/^[0-9a-f]{6}$/i', (string)$category->getVar('cat_color')) ? '#' . $category->getVar('cat_color') : '#3788d8';

            $this->categories[(int)$category->getVar('cat_id')] = ['name' => $category->getVar('cat_name'), 'color' => $color, 'ink' => self::ink($color), 'icon' => (string)$category->getVar('cat_icone', 'n')];
        }
        foreach ($helper->getHandler(\_EXTCAL_CLN_LOCATION)->getObjects() as $place) {
            $this->places[(int)$place->getVar('id')] = \trim($place->getVar('nom') . ', ' . $place->getVar('ville'), ', ');
        }
    }

    public function user(): ?\XoopsUser
    {
        return ($GLOBALS['xoopsUser'] ?? null) instanceof \XoopsUser ? $GLOBALS['xoopsUser'] : null;
    }

    /**
     * @return array<int, array{name: string, color: string, ink: string, icon: string}>
     */
    public function categories(): array
    {
        return $this->categories;
    }

    /**
     * @param int   $from       in the time of the visitor
     * @param int   $to         in the time of the visitor
     * @param int[] $categories empty for all
     * @param bool  $serverTime true gives the stored moments, as other calendar programs need them
     *
     * @return array<int, array<string, mixed>> in order of the start
     */
    public function between(int $from, int $to, array $categories = [], int $eventId = 0, bool $serverTime = false): array
    {
        // one day more on each side, because the visitor can live in another time zone
        $single = new \CriteriaCompo(new \Criteria('event_isrecur', 0));
        $single->add(new \Criteria('event_start', $to + 86400, '<='));
        $single->add(new \Criteria('event_end', $from - 86400, '>='));
        $repeated = new \CriteriaCompo(new \Criteria('event_isrecur', 1));
        $repeated->add(new \Criteria('event_start', $to + 86400, '<='));
        $time = new \CriteriaCompo($single);
        $time->add($repeated, 'OR');
        $where = new \CriteriaCompo($time);
        $where->add(new \Criteria('event_approved', 1));
        $this->events->addCatPermCriteria($where, $this->user());
        if ($categories) {
            $where->add(new \Criteria('cat_id', \array_map('intval', $categories), 'IN'));
        }
        if ($eventId) {
            $where->add(new \Criteria('event_id', $eventId));
        }

        $zone = Time::getHandler()->getUserTimeZone($this->user());
        $list = [];
        foreach ($this->events->getObjects($where) as $event) {
            $start  = (int)$event->getVar('event_start');
            $length = \max(0, (int)$event->getVar('event_end') - $start);
            if (!$serverTime) {
                $start = (int)\xoops_getUserTimestamp($start, $zone);
            }
            if ($event->getVar('event_isrecur')) {
                $rule   = new Recurrence((string)$event->getVar('event_recur_rules', 'n'), $start, (int)$this->helper->getConfig('week_start_day'));
                $starts = $rule->between($from, $to, $length);
            } else {
                $starts = $start <= $to && $start + $length >= $from ? [$start] : [];
            }
            foreach ($starts as $one) {
                $list[] = $this->entry($event, $one, $one + $length);
            }
        }
        \usort($list, static fn(array $a, array $b): int => [$a['start'], $a['id']] <=> [$b['start'], $b['id']]);

        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(Event $event, int $start, int $end): array
    {
        $id       = (int)$event->getVar('event_id');
        $category = $this->categories[(int)$event->getVar('cat_id')] ?? ['name' => '', 'color' => '#3788d8', 'ink' => '#ffffff', 'icon' => ''];
        // no time was entered: the event takes the whole day
        $allDay = '0000' === \date('Hi', $start) && ($end === $start || \in_array(\date('Hi', $end), ['0000', '2359'], true));

        return [
            'id'       => $id,
            'title'    => \html_entity_decode((string)$event->getVar('event_title'), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'),
            'text'     => \trim((string)\preg_replace('/\s+/', ' ', \html_entity_decode(\strip_tags((string)$event->getVar('event_desc')), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'))),
            'start'    => $start,
            'end'      => $end,
            'allDay'   => $allDay,
            'category' => \html_entity_decode($category['name'], \ENT_QUOTES | \ENT_HTML5, 'UTF-8'),
            'color'    => $category['color'],
            'ink'      => $category['ink'],
            'icon'     => Utility::iconUrl((string)$event->getVar('event_icone', 'n'), $category['icon']),
            'place'    => \html_entity_decode($this->places[(int)$event->getVar('event_location')] ?? '', \ENT_QUOTES | \ENT_HTML5, 'UTF-8'),
            'made'     => (int)$event->getVar('event_submitdate'),
            'url'      => \XOOPS_URL . '/modules/extcal/event.php?event=' . $id . ($event->getVar('event_isrecur') ? '&date=' . \date('Y-m-d', $start) : ''),
        ];
    }

    /**
     * Black or white, whichever is easier to read on the color.
     */
    private static function ink(string $color): string
    {
        [$r, $g, $b] = \array_map(static function (string $part): float {
            $value = \hexdec($part) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, \str_split(\substr($color, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.179 ? '#000000' : '#ffffff';
    }
}
