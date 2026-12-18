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
 * Tests of the reminders, of the thank-you e-mail and of the calendar view.
 *
 * @package    local_evenements
 * @category   test
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_evenements\booking_manager
 * @covers     \local_evenements\calendar_view
 */
final class notices_test extends \advanced_testcase {
    /**
     * Create an open event starting at the given time, with one booking.
     *
     * @param int $start
     * @return array [event, booking]
     */
    protected function make_event(int $start): array {
        global $DB;
        $now = time();
        $id = $DB->insert_record('local_evenements_event', (object) [
            'name' => 'Science night', 'description' => '', 'descriptionformat' => FORMAT_HTML, 'location' => 'Hall',
            'timestart' => $start, 'timeend' => 0, 'capacity' => 10, 'maxperbooking' => 5,
            'status' => booking_manager::STATUS_OPEN, 'timecreated' => $now, 'timemodified' => $now,
        ]);
        $event = booking_manager::get_event($id);
        $booking = participant_manager::add_participant($event, (object) ['firstname' => 'Ana', 'lastname' => 'Test']);
        $DB->set_field('local_evenements_booking', 'email', 'ana@example.com', ['id' => $booking->id]);
        return [$event, $DB->get_record('local_evenements_booking', ['id' => $booking->id])];
    }

    /**
     * The early reminder is sent once, and the short one later.
     */
    public function test_early_and_short_reminders(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('reminderdays', 7, 'local_evenements');
        set_config('reminderhours', 24, 'local_evenements');
        $sink = $this->redirectEmails();
        [$event, $booking] = $this->make_event(time() + 3 * DAYSECS);
        $sink->clear();
        $this->assertSame(1, booking_manager::send_due_reminders());
        $this->assertSame(0, booking_manager::send_due_reminders());
        $this->assertCount(1, $sink->get_messages());

        // The event comes closer: the short reminder is still sent once.
        global $DB;
        $DB->set_field('local_evenements_event', 'timestart', time() + 10 * HOURSECS, ['id' => $event->id]);
        $this->assertSame(1, booking_manager::send_due_reminders());
        $this->assertSame(0, booking_manager::send_due_reminders());
    }

    /**
     * An event that is already close only gets the short reminder.
     */
    public function test_close_event_gets_one_reminder(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('reminderdays', 7, 'local_evenements');
        set_config('reminderhours', 24, 'local_evenements');
        $this->redirectEmails();
        $this->make_event(time() + 5 * HOURSECS);
        $this->assertSame(1, booking_manager::send_due_reminders());
        $this->assertSame(0, booking_manager::send_due_reminders());
    }

    /**
     * The thank-you e-mail only goes to people who came, once.
     */
    public function test_thanks_after_event(): void {
        global $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $sink = $this->redirectEmails();
        [$event, $booking] = $this->make_event(time() - 6 * HOURSECS);
        $sink->clear();
        $this->assertSame(0, booking_manager::send_due_thanks(), 'Disabled by default');
        set_config('thanksemail', 1, 'local_evenements');
        $this->assertSame(0, booking_manager::send_due_thanks(), 'Nobody was checked in');
        $ticket = $DB->get_record('local_evenements_ticket', ['bookingid' => $booking->id]);
        booking_manager::check_in($ticket, (int) $USER->id);
        $this->assertSame(1, booking_manager::send_due_thanks());
        $this->assertSame(0, booking_manager::send_due_thanks());
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * Events are grouped by day and shown in the right cells of the month.
     */
    public function test_month_view(): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        $this->setAdminUser();
        $start = make_timestamp(2027, 3, 12, 18);
        $event = (object) ['id' => 5, 'name' => 'Open day', 'timestart' => $start, 'timeend' => $start + HOURSECS,
            'location' => 'Hall, room 2'];
        $days = calendar_view::group_by_day([$event], 2027, 3);
        $this->assertArrayHasKey(12, $days);
        $this->assertSame([], calendar_view::group_by_day([$event], 2027, 4));
        $html = calendar_view::render_month([$event], 2027, 3);
        $this->assertStringContainsString('Open day', $html);
        $this->assertSame(31, substr_count($html, 'evt-cal-day'));
        $ics = calendar_view::build_ics([$event]);
        $this->assertStringContainsString('SUMMARY:Open day', $ics);
        $this->assertStringContainsString('DTSTART:20270312T180000Z', $ics);
        $this->assertStringContainsString('LOCATION:Hall\, room 2', $ics);
    }
}
