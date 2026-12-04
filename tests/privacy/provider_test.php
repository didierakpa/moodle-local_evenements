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

namespace local_evenements\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\tests\provider_testcase;

/**
 * Tests of the privacy provider.
 *
 * @package    local_evenements
 * @category   test
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_evenements\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * The last editor of an event is found, exported and anonymised.
     */
    public function test_last_editor_of_an_event(): void {
        global $DB;
        $this->resetAfterTest();
        $editor = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_evenements');
        $event = $plugin->create_event(['name' => 'Open day', 'usermodified' => $editor->id]);
        $context = \context_system::instance();

        // The metadata declare the field.
        $metadata = provider::get_metadata(new \core_privacy\local\metadata\collection('local_evenements'));
        $fields = null;
        foreach ($metadata->get_collection() as $item) {
            if ($item->get_name() === 'local_evenements_event') {
                $fields = $item->get_privacy_fields();
            }
        }
        $this->assertNotNull($fields);
        $this->assertArrayHasKey('usermodified', $fields);

        // The editor has data, another user has none.
        $this->assertContains(
            (int) $context->id,
            array_map('intval', provider::get_contexts_for_userid((int) $editor->id)->get_contextids())
        );
        $this->assertEmpty(provider::get_contexts_for_userid((int) $other->id)->get_contextids());
        $userlist = new userlist($context, 'local_evenements');
        provider::get_users_in_context($userlist);
        $this->assertContains((int) $editor->id, array_map('intval', $userlist->get_userids()));

        // Export.
        $this->export_context_data_for_user((int) $editor->id, $context, 'local_evenements');
        $this->assertTrue(\core_privacy\local\request\writer::with_context($context)->has_any_data());

        // Deletion keeps the event and removes the name of its editor.
        provider::delete_data_for_user(new approved_contextlist($editor, 'local_evenements', [$context->id]));
        $this->assertEquals(0, $DB->get_field('local_evenements_event', 'usermodified', ['id' => $event->id]));
        $this->assertTrue($DB->record_exists('local_evenements_event', ['id' => $event->id]));

        $DB->set_field('local_evenements_event', 'usermodified', $editor->id, ['id' => $event->id]);
        provider::delete_data_for_users(new approved_userlist($context, 'local_evenements', [$editor->id]));
        $this->assertEquals(0, $DB->get_field('local_evenements_event', 'usermodified', ['id' => $event->id]));
    }
}
