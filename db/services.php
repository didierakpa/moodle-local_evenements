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

/**
 * External functions of the plugin: offline check-in for Moodle users and the door app (access code).
 *
 * @package    local_evenements
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_evenements_get_offline_tickets' => [
        'classname' => 'local_evenements\external\scanning',
        'methodname' => 'get_offline_tickets',
        'description' => 'Tickets of an event, to check people in without network.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => '',
    ],
    'local_evenements_sync_scans' => [
        'classname' => 'local_evenements\external\scanning',
        'methodname' => 'sync_scans',
        'description' => 'Records the entries scanned without network.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => '',
    ],
    // The functions of the door app identify the operator by his access code, not by a Moodle account.
    'local_evenements_operator_login' => [
        'classname' => 'local_evenements\external\operator',
        'methodname' => 'login',
        'description' => 'Door app: sign the operator in with his access code.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => false,
    ],
    'local_evenements_operator_list' => [
        'classname' => 'local_evenements\external\operator',
        'methodname' => 'list_tickets',
        'description' => 'Door app: tickets of the event, kept in the phone for offline use.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => false,
    ],
    'local_evenements_operator_checkin' => [
        'classname' => 'local_evenements\external\operator',
        'methodname' => 'checkin',
        'description' => 'Door app: check a ticket in.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => false,
    ],
    'local_evenements_operator_undo' => [
        'classname' => 'local_evenements\external\operator',
        'methodname' => 'undo',
        'description' => 'Door app: cancel a check-in.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => false,
    ],
    'local_evenements_operator_sync' => [
        'classname' => 'local_evenements\external\operator',
        'methodname' => 'sync',
        'description' => 'Door app: record the entries scanned without network.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => false,
    ],
];
