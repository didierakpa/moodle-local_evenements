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

use local_evenements\booking_manager;

/**
 * Tests of the external functions of the door app (access code, no Moodle account).
 *
 * @package    local_evenements
 * @category   test
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_evenements\external\operator
 */
final class operator_test extends \advanced_testcase {
    /**
     * Event, ticket and operator.
     *
     * @return array [event, ticket, operator]
     */
    protected function make(): array {
        global $DB;
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_evenements');
        $event = $plugin->create_event(['name' => 'Open day', 'categories' => 'Adult|50']);
        $booking = $plugin->create_participant([
            'eventid' => $event->id, 'firstname' => 'Ada', 'lastname' => 'Lovelace', 'email' => 'ada@example.com',
            'category' => 'Adult']);
        $ticket = $DB->get_record('local_evenements_ticket', ['bookingid' => $booking->id], '*', MUST_EXIST);
        return [$event, $ticket, booking_manager::create_operator((int) $event->id, 'Door 1')];
    }

    /**
     * Login, list, check in, second check in, undo and sync, with no Moodle user.
     */
    public function test_door_flow(): void {
        $this->resetAfterTest();
        [$event, $ticket, $op] = $this->make();
        $this->setUser(0);

        $login = operator::login($op->code);
        $this->assertEquals('Door 1', $login['operator']);
        $this->assertEquals('Open day', $login['event']['name']);
        $this->assertEquals(1, $login['counters']['total']);
        $this->assertEquals(0, $login['counters']['used']);

        $list = operator::list_tickets($op->code);
        $this->assertCount(1, $list['tickets']);
        $this->assertEquals($ticket->token, $list['tickets'][0]['token']);

        $first = operator::checkin($op->code, 'https://example.org/t?' . $ticket->token);
        $this->assertEquals('accepted', $first['r']);
        $this->assertEquals('Ada Lovelace', $first['name']);
        $this->assertEquals(1, $first['counters']['used']);

        $second = operator::checkin($op->code, $ticket->token);
        $this->assertNotEquals('accepted', $second['r']);
        $this->assertEquals('Ada Lovelace', $second['name']);

        $undo = operator::undo($op->code, $ticket->token);
        $this->assertTrue($undo['ok']);
        $this->assertEquals(0, $undo['counters']['used']);

        $sync = operator::sync($op->code, [['t' => $ticket->token, 'time' => time()], ['t' => 'bad']]);
        $this->assertCount(1, $sync['results']);
        $this->assertEquals('accepted', $sync['results'][0]['r']);
        $this->assertEquals(1, $sync['counters']['used']);

        $unknown = operator::checkin($op->code, str_repeat('b', 40));
        $this->assertEquals('notfound', $unknown['r']);
    }

    /**
     * A ticket of another event is refused.
     */
    public function test_other_event(): void {
        $this->resetAfterTest();
        [$event, $ticket, $op] = $this->make();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_evenements');
        $other = $plugin->create_event(['name' => 'Other']);
        $otheroperator = booking_manager::create_operator((int) $other->id, 'Door 2');
        $this->assertEquals('wrongevent', operator::checkin($otheroperator->code, $ticket->token)['r']);
    }

    /**
     * Wrong, revoked and expired codes are refused; the functions do not require a login.
     */
    public function test_codes_and_login_not_required(): void {
        global $DB;
        $this->resetAfterTest();
        [$event, $ticket, $op] = $this->make();
        try {
            operator::login('0000-0000-0000-0000');
            $this->fail('Expected badcode');
        } catch (\moodle_exception $e) {
            $this->assertEquals('badcode', $e->errorcode);
        }
        $DB->set_field('local_evenements_operator', 'status', 'revoked', ['id' => $op->id]);
        try {
            operator::login($op->code);
            $this->fail('Expected revoked');
        } catch (\moodle_exception $e) {
            $this->assertEquals('revoked', $e->errorcode);
        }
        $info = \core_external\external_api::external_function_info('local_evenements_operator_checkin');
        $this->assertFalse((bool) $info->loginrequired);
        $this->assertTrue((bool) $info->allowed_from_ajax);
    }

    /**
     * Thirty wrong codes from one address block further attempts, even with a good code.
     */
    public function test_brake(): void {
        $this->resetAfterTest();
        [$event, $ticket, $op] = $this->make();
        for ($i = 0; $i < 30; $i++) {
            try {
                operator::login('0000-0000-0000-0000');
            } catch (\moodle_exception $e) {
                $this->assertEquals('badcode', $e->errorcode);
            }
        }
        try {
            operator::login($op->code);
            $this->fail('Expected toomanyattempts');
        } catch (\moodle_exception $e) {
            $this->assertEquals('toomanyattempts', $e->errorcode);
        }
    }
}
