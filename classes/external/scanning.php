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

namespace local_evenements\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_evenements\booking_manager;

/**
 * Check-in page of Moodle users: the ticket list kept on the phone for offline use, and the entries scanned offline.
 *
 * @package    local_evenements
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scanning extends external_api {
    /**
     * Parameters of get_offline_tickets.
     *
     * @return external_function_parameters
     */
    public static function get_offline_tickets_parameters(): external_function_parameters {
        return new external_function_parameters([
            'eventid' => new external_value(PARAM_INT, 'Event id'),
        ]);
    }

    /**
     * Tickets of an event, for the offline check-in.
     *
     * @param int $eventid
     * @return array
     */
    public static function get_offline_tickets(int $eventid): array {
        global $DB;
        ['eventid' => $eventid] = self::validate_parameters(self::get_offline_tickets_parameters(), ['eventid' => $eventid]);
        $context = \context_system::instance();
        self::validate_context($context);
        if (!has_capability('local/evenements:scan', $context) && !booking_manager::can_manage($eventid)) {
            require_capability('local/evenements:scan', $context);
        }
        $event = booking_manager::get_event($eventid);
        $categories = booking_manager::get_categories($eventid);
        $tickets = [];
        foreach ($DB->get_records('local_evenements_ticket', ['eventid' => $eventid]) as $t) {
            if ($t->status === booking_manager::TICKET_CANCELLED) {
                continue;
            }
            $tickets[] = [
                'token' => $t->token,
                'name' => trim($t->firstname . ' ' . $t->lastname),
                'category' => (string) ($categories[$t->tickettypeid]->name ?? ''),
                'used' => $t->status === booking_manager::TICKET_USED ? 1 : 0,
            ];
        }
        return [
            'id' => $eventid,
            'name' => format_string($event->name, true, ['context' => $context, 'escape' => false]),
            'time' => time(),
            'tickets' => $tickets,
        ];
    }

    /**
     * Return value of get_offline_tickets.
     *
     * @return external_single_structure
     */
    public static function get_offline_tickets_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Event id'),
            'name' => new external_value(PARAM_TEXT, 'Event name'),
            'time' => new external_value(PARAM_INT, 'Time of the download'),
            'tickets' => new external_multiple_structure(new external_single_structure([
                'token' => new external_value(PARAM_ALPHANUM, 'Ticket token'),
                'name' => new external_value(PARAM_TEXT, 'Holder'),
                'category' => new external_value(PARAM_TEXT, 'Category'),
                'used' => new external_value(PARAM_INT, '1 when already checked in'),
            ])),
        ]);
    }

    /**
     * Parameters of sync_scans.
     *
     * @return external_function_parameters
     */
    public static function sync_scans_parameters(): external_function_parameters {
        return new external_function_parameters([
            'scans' => new external_multiple_structure(new external_single_structure([
                't' => new external_value(PARAM_RAW_TRIMMED, 'Ticket token'),
                'time' => new external_value(PARAM_INT, 'Time of the scan', VALUE_DEFAULT, 0),
            ])),
        ]);
    }

    /**
     * Record the entries scanned offline.
     *
     * @param array $scans
     * @return array
     */
    public static function sync_scans(array $scans): array {
        global $USER;
        ['scans' => $scans] = self::validate_parameters(self::sync_scans_parameters(), ['scans' => $scans]);
        $context = \context_system::instance();
        self::validate_context($context);
        $out = [];
        foreach (array_slice($scans, 0, 500) as $scan) {
            $token = strtolower((string) $scan['t']);
            if (!preg_match('/^[0-9a-f]{40}$/', $token)) {
                continue;
            }
            $ticket = booking_manager::get_ticket_by_token($token);
            if (!$ticket) {
                $out[] = ['t' => $token, 'r' => 'notfound'];
                continue;
            }
            if (!has_capability('local/evenements:scan', $context) && !booking_manager::can_manage((int) $ticket->eventid)) {
                $out[] = ['t' => $token, 'r' => 'forbidden'];
                continue;
            }
            $out[] = ['t' => $token, 'r' => booking_manager::check_in($ticket, (int) $USER->id, (int) $scan['time'])];
        }
        return ['results' => $out];
    }

    /**
     * Return value of sync_scans.
     *
     * @return external_single_structure
     */
    public static function sync_scans_returns(): external_single_structure {
        return new external_single_structure([
            'results' => new external_multiple_structure(new external_single_structure([
                't' => new external_value(PARAM_ALPHANUM, 'Ticket token'),
                'r' => new external_value(PARAM_ALPHANUMEXT, 'Result: accepted, already used, notfound...'),
            ])),
        ]);
    }
}
