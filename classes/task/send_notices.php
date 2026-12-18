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

namespace local_evenements\task;

use local_evenements\booking_manager;

/**
 * Sends the reminder e-mails before an event and the survey e-mails after it.
 *
 * @package    local_evenements
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_notices extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('noticestask', 'local_evenements');
    }

    /**
     * Send the pending e-mails.
     */
    public function execute(): void {
        $reminders = booking_manager::send_due_reminders();
        $surveys = booking_manager::send_due_surveys();
        $thanks = booking_manager::send_due_thanks();
        mtrace('local_evenements: ' . $reminders . ' reminder(s), ' . $surveys . ' survey e-mail(s) and ' .
            $thanks . ' thank-you e-mail(s) sent.');
    }
}
