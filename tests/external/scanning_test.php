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
 * Tests of the external functions of the offline check-in (Moodle users).
 *
 * @package    local_evenements
 * @category   test
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_evenements\external\scanning
 */
final class scanning_test extends \advanced_testcase {
    /**
     * Event with one participant.
     *
     * @return array [event, ticket]
     */
    protected function make(): array {
        global $DB;
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_evenements');
        $event = $plugin->create_event(['name' => 'Open day', 'categories' => 'Adult|50']);
        $booking = $plugin->create_participant([
            'eventid' => $event->id, 'firstname' => 'Ada', 'lastname' => 'Lovelace', 'email' => 'ada@example.com',
            'category' => 'Adult']);
        $ticket = $DB->get_record('local_evenements_ticket', ['bookingid' => $booking->id], '*', MUST_EXIST);
        return [$event, $ticket];
    }

    /**
     * An administrator downloads the tickets and syncs an entry; a second sync reports the ticket as used.
     */
    public function test_download_and_sync(): void {
        $this->resetAfterTest();
        [$event, $ticket] = $this->make();
        $this->setAdminUser();

        $list = scanning::get_offline_tickets_returns();
        $data = \core_external\external_api::clean_returnvalue(
            $list,
            scanning::get_offline_tickets((int) $event->id)
        );
        $this->assertEquals('Open day', $data['name']);
        $this->assertCount(1, $data['tickets']);
        $this->assertEquals($ticket->token, $data['tickets'][0]['token']);
        $this->assertEquals('Ada Lovelace', $data['tickets'][0]['name']);
        $this->assertEquals(0, $data['tickets'][0]['used']);

        $scans = [['t' => strtoupper($ticket->token), 'time' => time()], ['t' => 'zz'], ['t' => str_repeat('a', 40), 'time' => 0]];
        $out = \core_external\external_api::clean_returnvalue(
            scanning::sync_scans_returns(),
            scanning::sync_scans($scans)
        );
        $this->assertCount(2, $out['results']);
        $this->assertEquals('accepted', $out['results'][0]['r']);
        $this->assertEquals('notfound', $out['results'][1]['r']);

        $again = scanning::sync_scans([['t' => $ticket->token, 'time' => time()]]);
        $this->assertNotEquals('accepted', $again['results'][0]['r']);
    }

    /**
     * A user without the scan capability cannot use the functions.
     */
    public function test_requires_capability(): void {
        $this->resetAfterTest();
        [$event, $ticket] = $this->make();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        try {
            scanning::get_offline_tickets((int) $event->id);
            $this->fail('Expected a capability exception');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString('scan', $e->getMessage() . $e->errorcode . ($e->a ?? ''));
        }
        $out = scanning::sync_scans([['t' => $ticket->token, 'time' => time()]]);
        $this->assertEquals('forbidden', $out['results'][0]['r']);
    }
}
