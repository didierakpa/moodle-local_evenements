<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_evenements;

/**
 * Monthly calendar of the public events and calendar feed (.ics) of all of them.
 *
 * @package    local_evenements
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class calendar_view {
    /**
     * Group events by day number for a month.
     *
     * @param \stdClass[] $events
     * @param int $year
     * @param int $month 1 to 12
     * @return array[] Day number => list of events starting that day
     */
    public static function group_by_day(array $events, int $year, int $month): array {
        $days = [];
        foreach ($events as $event) {
            $date = usergetdate((int) $event->timestart);
            if ($date['year'] === $year && $date['mon'] === $month) {
                $days[$date['mday']][] = $event;
            }
        }
        return $days;
    }

    /**
     * HTML table of a month, one cell per day, with the events of the day as links.
     *
     * @param \stdClass[] $events
     * @param int $year
     * @param int $month 1 to 12
     * @return string
     */
    public static function render_month(array $events, int $year, int $month): string {
        $days = self::group_by_day($events, $year, $month);
        $first = make_timestamp($year, $month, 1);
        $count = (int) date('t', $first);
        $startwday = (int) \core_calendar\type_factory::get_calendar_instance()->get_starting_weekday();
        $offset = ((int) usergetdate($first)['wday'] - $startwday + 7) % 7;

        $head = '';
        for ($i = 0; $i < 7; $i++) {
            // 1 January 2023 was a Sunday.
            $name = userdate(make_timestamp(2023, 1, 1 + ($startwday + $i) % 7, 12), '%a');
            $head .= \html_writer::tag('th', $name, ['scope' => 'col']);
        }
        $rows = '';
        $cells = [];
        for ($i = 0; $i < $offset; $i++) {
            $cells[] = \html_writer::tag('td', '', ['class' => 'evt-cal-empty']);
        }
        $today = usergetdate(time());
        for ($d = 1; $d <= $count; $d++) {
            $list = '';
            foreach ($days[$d] ?? [] as $event) {
                $list .= \html_writer::link(
                    new \moodle_url('/local/evenements/event.php', ['id' => $event->id]),
                    userdate((int) $event->timestart, '%H:%M') . ' ' . format_string($event->name),
                    ['class' => 'evt-cal-event']
                );
            }
            $istoday = $today['year'] === $year && $today['mon'] === $month && $today['mday'] === $d;
            $cells[] = \html_writer::tag(
                'td',
                \html_writer::span((string) $d, 'evt-cal-day') . $list,
                ['class' => 'evt-cal-cell' . ($istoday ? ' is-today' : '') . ($list !== '' ? ' has-events' : '')]
            );
        }
        while (count($cells) % 7) {
            $cells[] = \html_writer::tag('td', '', ['class' => 'evt-cal-empty']);
        }
        foreach (array_chunk($cells, 7) as $week) {
            $rows .= \html_writer::tag('tr', implode('', $week));
        }
        return \html_writer::tag(
            'table',
            \html_writer::tag('thead', \html_writer::tag('tr', $head)) . \html_writer::tag('tbody', $rows),
            ['class' => 'evt-cal']
        );
    }

    /**
     * Escape a text for an iCalendar property.
     *
     * @param string $text
     * @return string
     */
    protected static function escape(string $text): string {
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace([';', ','], ['\;', '\,'], $text);
        return str_replace(["\r\n", "\n", "\r"], '\n', $text);
    }

    /**
     * Calendar file (.ics) with all the given events.
     *
     * @param \stdClass[] $events
     * @return string
     */
    public static function build_ics(array $events): string {
        global $CFG;
        $host = parse_url($CFG->wwwroot, PHP_URL_HOST);
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//local_evenements//Moodle//FR', 'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH'];
        foreach ($events as $event) {
            $end = $event->timeend ?: $event->timestart + 2 * HOURSECS;
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:event' . $event->id . '@' . $host;
            $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z', time());
            $lines[] = 'DTSTART:' . gmdate('Ymd\THis\Z', (int) $event->timestart);
            $lines[] = 'DTEND:' . gmdate('Ymd\THis\Z', (int) $end);
            $lines[] = 'SUMMARY:' . self::escape(format_string($event->name, true, ['escape' => false]));
            $lines[] = 'LOCATION:' . self::escape((string) ($event->location ?? ''));
            $lines[] = 'URL:' . (new \moodle_url('/local/evenements/event.php', ['id' => $event->id]))->out(false);
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';
        return implode("\r\n", $lines) . "\r\n";
    }
}
