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
 * Door app (PWA). The operator is identified by his access code, sent with each call: no Moodle account and
 * no cookie are involved, so these functions do not require a login.
 *
 * @package    local_evenements
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class operator extends external_api {
    /**
     * Identify the operator by his access code. Wrong codes are slowed down: 30 failures per address and ten minutes.
     *
     * @param string $code Access code
     * @return array [operator record, event record]
     * @throws \moodle_exception badcode, revoked or toomanyattempts
     */
    private static function authenticate(string $code): array {
        global $DB;
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, 'local_evenements', 'oplogin');
        $ipkey = md5(getremoteaddr());
        $failures = (int) $cache->get($ipkey);
        if ($failures >= 30) {
            throw new \moodle_exception('toomanyattempts', 'local_evenements');
        }
        $operator = booking_manager::get_operator_by_code($code);
        if (!$operator) {
            $cache->set($ipkey, $failures + 1);
            throw new \moodle_exception('badcode', 'local_evenements');
        }
        $event = booking_manager::get_event((int) $operator->eventid);
        if (!booking_manager::operator_active($operator, $event)) {
            throw new \moodle_exception('revoked', 'local_evenements');
        }
        $DB->set_field('local_evenements_operator', 'lastseen', time(), ['id' => $operator->id]);
        return [$operator, $event];
    }

    /**
     * Counters of the event.
     *
     * @param \stdClass $event
     * @return array
     */
    private static function counters(\stdClass $event): array {
        global $DB;
        return [
            'total' => booking_manager::count_tickets((int) $event->id),
            'used' => $DB->count_records('local_evenements_ticket', [
                'eventid' => $event->id, 'status' => booking_manager::TICKET_USED]),
        ];
    }

    /**
     * Description of the counters.
     *
     * @return external_single_structure
     */
    private static function counters_structure(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Tickets'),
            'used' => new external_value(PARAM_INT, 'Tickets checked in'),
        ]);
    }

    /**
     * Name, category and slot of a ticket for the door screens.
     *
     * @param \stdClass $ticket
     * @param \stdClass $event
     * @return array
     */
    private static function describe(\stdClass $ticket, \stdClass $event): array {
        $categories = booking_manager::get_categories((int) $event->id);
        return [
            'name' => trim($ticket->firstname . ' ' . $ticket->lastname),
            'cat' => booking_manager::ticket_label($ticket, $categories),
            'slot' => booking_manager::ticket_slot_label($ticket),
        ];
    }

    /**
     * Ticket token found in a scanned or typed text, or empty.
     *
     * @param string $text
     * @return string
     */
    private static function token_in(string $text): string {
        return preg_match('/[0-9a-f]{40}/', strtolower($text), $m) ? $m[0] : '';
    }

    /**
     * Parameters of login.
     *
     * @return external_function_parameters
     */
    public static function login_parameters(): external_function_parameters {
        return new external_function_parameters([
            'code' => new external_value(PARAM_RAW_TRIMMED, 'Access code'),
        ]);
    }

    /**
     * Sign the operator in.
     *
     * @param string $code
     * @return array
     */
    public static function login(string $code): array {
        ['code' => $code] = self::validate_parameters(self::login_parameters(), ['code' => $code]);
        [$operator, $event] = self::authenticate($code);
        $context = \context_system::instance();
        return [
            'operator' => format_string($operator->name, true, ['context' => $context, 'escape' => false]),
            'event' => [
                'name' => format_string($event->name, true, ['context' => $context, 'escape' => false]),
                'when' => booking_manager::event_when($event),
                'location' => (string) ($event->location ?? ''),
            ],
            'counters' => self::counters($event),
        ];
    }

    /**
     * Return value of login.
     *
     * @return external_single_structure
     */
    public static function login_returns(): external_single_structure {
        return new external_single_structure([
            'operator' => new external_value(PARAM_TEXT, 'Operator name'),
            'event' => new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Event name'),
                'when' => new external_value(PARAM_TEXT, 'Date and time'),
                'location' => new external_value(PARAM_TEXT, 'Place'),
            ]),
            'counters' => self::counters_structure(),
        ]);
    }

    /**
     * Parameters of list_tickets.
     *
     * @return external_function_parameters
     */
    public static function list_tickets_parameters(): external_function_parameters {
        return self::login_parameters();
    }

    /**
     * Tickets of the operator's event, kept in the phone for offline use.
     *
     * @param string $code
     * @return array
     */
    public static function list_tickets(string $code): array {
        global $DB;
        ['code' => $code] = self::validate_parameters(self::list_tickets_parameters(), ['code' => $code]);
        [, $event] = self::authenticate($code);
        $categories = booking_manager::get_categories((int) $event->id);
        $tickets = [];
        foreach ($DB->get_records('local_evenements_ticket', ['eventid' => $event->id]) as $t) {
            if ($t->status === booking_manager::TICKET_CANCELLED) {
                continue;
            }
            $tickets[] = [
                'token' => $t->token,
                'name' => trim($t->firstname . ' ' . $t->lastname),
                'cat' => booking_manager::ticket_label($t, $categories),
                'slot' => booking_manager::ticket_slot_label($t),
                'used' => $t->status === booking_manager::TICKET_USED ? 1 : 0,
            ];
        }
        return ['tickets' => $tickets, 'counters' => self::counters($event), 'time' => time()];
    }

    /**
     * Return value of list_tickets.
     *
     * @return external_single_structure
     */
    public static function list_tickets_returns(): external_single_structure {
        return new external_single_structure([
            'tickets' => new external_multiple_structure(new external_single_structure([
                'token' => new external_value(PARAM_ALPHANUM, 'Ticket token'),
                'name' => new external_value(PARAM_TEXT, 'Holder'),
                'cat' => new external_value(PARAM_TEXT, 'Category'),
                'slot' => new external_value(PARAM_TEXT, 'Time slot'),
                'used' => new external_value(PARAM_INT, '1 when already checked in'),
            ])),
            'counters' => self::counters_structure(),
            'time' => new external_value(PARAM_INT, 'Time of the answer'),
        ]);
    }

    /**
     * Parameters of checkin.
     *
     * @return external_function_parameters
     */
    public static function checkin_parameters(): external_function_parameters {
        return new external_function_parameters([
            'code' => new external_value(PARAM_RAW_TRIMMED, 'Access code'),
            't' => new external_value(PARAM_RAW_TRIMMED, 'Ticket token, or the text of the QR code'),
        ]);
    }

    /**
     * Check a ticket in.
     *
     * @param string $code
     * @param string $t
     * @return array
     */
    public static function checkin(string $code, string $t): array {
        ['code' => $code, 't' => $t] = self::validate_parameters(self::checkin_parameters(), ['code' => $code, 't' => $t]);
        [$operator, $event] = self::authenticate($code);
        $empty = ['name' => '', 'cat' => '', 'slot' => '', 'usedat' => 0, 'by' => '', 'counters' => self::counters($event)];
        $token = self::token_in($t);
        $ticket = $token ? booking_manager::get_ticket_by_token($token) : false;
        if (!$ticket) {
            return ['r' => 'notfound'] + $empty;
        }
        if ((int) $ticket->eventid !== (int) $event->id) {
            return ['r' => 'wrongevent'] + $empty;
        }
        $result = booking_manager::check_in($ticket, 0, 0, (int) $operator->id);
        $fresh = booking_manager::get_ticket_by_token($token);
        return ['r' => $result] + self::describe($fresh, $event) + [
            'usedat' => (int) $fresh->timeused,
            'by' => $result === 'accepted' ? '' : (string) booking_manager::validated_by($fresh),
            'counters' => self::counters($event),
        ];
    }

    /**
     * Return value of checkin.
     *
     * @return external_single_structure
     */
    public static function checkin_returns(): external_single_structure {
        return new external_single_structure([
            'r' => new external_value(PARAM_ALPHANUMEXT, 'Result: accepted, used, notfound, wrongevent...'),
            'name' => new external_value(PARAM_TEXT, 'Holder'),
            'cat' => new external_value(PARAM_TEXT, 'Category'),
            'slot' => new external_value(PARAM_TEXT, 'Time slot'),
            'usedat' => new external_value(PARAM_INT, 'Time of the first check-in'),
            'by' => new external_value(PARAM_TEXT, 'Who checked the ticket in'),
            'counters' => self::counters_structure(),
        ]);
    }

    /**
     * Parameters of undo.
     *
     * @return external_function_parameters
     */
    public static function undo_parameters(): external_function_parameters {
        return self::checkin_parameters();
    }

    /**
     * Cancel a check-in.
     *
     * @param string $code
     * @param string $t
     * @return array
     */
    public static function undo(string $code, string $t): array {
        ['code' => $code, 't' => $t] = self::validate_parameters(self::undo_parameters(), ['code' => $code, 't' => $t]);
        [$operator, $event] = self::authenticate($code);
        $ticket = booking_manager::get_ticket_by_token(strtolower($t));
        $ok = $ticket && (int) $ticket->eventid === (int) $event->id
            && booking_manager::undo_check_in($ticket, (int) $operator->id);
        return ['ok' => (bool) $ok, 'counters' => self::counters($event)];
    }

    /**
     * Return value of undo.
     *
     * @return external_single_structure
     */
    public static function undo_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Whether the check-in was cancelled'),
            'counters' => self::counters_structure(),
        ]);
    }

    /**
     * Parameters of sync.
     *
     * @return external_function_parameters
     */
    public static function sync_parameters(): external_function_parameters {
        return new external_function_parameters([
            'code' => new external_value(PARAM_RAW_TRIMMED, 'Access code'),
            'scans' => new external_multiple_structure(new external_single_structure([
                't' => new external_value(PARAM_RAW_TRIMMED, 'Ticket token'),
                'time' => new external_value(PARAM_INT, 'Time of the scan', VALUE_DEFAULT, 0),
            ])),
        ]);
    }

    /**
     * Record the entries scanned offline.
     *
     * @param string $code
     * @param array $scans
     * @return array
     */
    public static function sync(string $code, array $scans): array {
        ['code' => $code, 'scans' => $scans] = self::validate_parameters(
            self::sync_parameters(),
            ['code' => $code, 'scans' => $scans]
        );
        [$operator, $event] = self::authenticate($code);
        $out = [];
        foreach (array_slice($scans, 0, 500) as $scan) {
            $token = strtolower((string) $scan['t']);
            if (!preg_match('/^[0-9a-f]{40}$/', $token)) {
                continue;
            }
            $ticket = booking_manager::get_ticket_by_token($token);
            if (!$ticket || (int) $ticket->eventid !== (int) $event->id) {
                $out[] = ['t' => $token, 'r' => 'notfound'];
                continue;
            }
            $out[] = ['t' => $token, 'r' => booking_manager::check_in($ticket, 0, (int) $scan['time'], (int) $operator->id)];
        }
        return ['results' => $out, 'counters' => self::counters($event)];
    }

    /**
     * Return value of sync.
     *
     * @return external_single_structure
     */
    public static function sync_returns(): external_single_structure {
        return new external_single_structure([
            'results' => new external_multiple_structure(new external_single_structure([
                't' => new external_value(PARAM_ALPHANUM, 'Ticket token'),
                'r' => new external_value(PARAM_ALPHANUMEXT, 'Result'),
            ])),
            'counters' => self::counters_structure(),
        ]);
    }
}
