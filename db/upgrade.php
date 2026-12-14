<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Upgrade steps for the Buttons course format.
 *
 * @package     format_buttons
 * @category    upgrade
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Execute the plugin upgrade steps from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_format_buttons_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2025110406) {
        // The group colour option was renamed from group_colorfontN to group_bgcolorN,
        // because it sets the background colour of the buttons. Keep the saved values.
        $oldprefix = 'group_colorfont';
        $records = $DB->get_records_select(
            'course_format_options',
            'format = :format AND ' . $DB->sql_like('name', ':name'),
            ['format' => 'buttons', 'name' => $DB->sql_like_escape($oldprefix) . '%']
        );
        foreach ($records as $record) {
            $newname = 'group_bgcolor' . substr($record->name, strlen($oldprefix));
            $exists = $DB->record_exists('course_format_options', [
                'courseid' => $record->courseid,
                'format' => $record->format,
                'sectionid' => $record->sectionid,
                'name' => $newname,
            ]);
            if ($exists) {
                // A value with the new name already exists: it wins, drop the old one.
                $DB->delete_records('course_format_options', ['id' => $record->id]);
            } else {
                $DB->set_field('course_format_options', 'name', $newname, ['id' => $record->id]);
            }
        }

        upgrade_plugin_savepoint(true, 2025110406, 'format', 'buttons');
    }

    if ($oldversion < 2026120700) {
        // The site default of the numbering setting was 'option1', which is not one of its choices:
        // replace it, and any course that saved it, with 'number' (what 'option1' displayed).
        if (get_config('format_buttons', 'selectoption') === 'option1') {
            set_config('selectoption', 'number', 'format_buttons');
        }
        $DB->set_field_select(
            'course_format_options',
            'value',
            'number',
            'format = :format AND name = :name AND ' . $DB->sql_compare_text('value') . ' = ' . $DB->sql_compare_text(':value'),
            ['format' => 'buttons', 'name' => 'selectoption', 'value' => 'option1']
        );

        upgrade_plugin_savepoint(true, 2026120700, 'format', 'buttons');
    }

    return true;
}
