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
 * Upgrade steps of the Buttons course format.
 *
 * @package     format_buttons
 * @category    upgrade
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_format_buttons_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026120700) {
        // Version 2.0 adds an animation and a section header, on by default in new courses. Existing courses keep
        // their look: both are stored off for them.
        $keep = ['btn_animation' => 'none', 'btn_sectionheader' => '0'];
        $courses = $DB->get_fieldset_sql(
            "SELECT DISTINCT courseid FROM {course_format_options} WHERE format = 'buttons' AND sectionid = 0
             UNION SELECT id FROM {course} WHERE format = 'buttons'"
        );
        foreach ($courses as $courseid) {
            foreach ($keep as $name => $value) {
                $params = ['courseid' => $courseid, 'format' => 'buttons', 'sectionid' => 0, 'name' => $name];
                if (!$DB->record_exists('course_format_options', $params)) {
                    $DB->insert_record('course_format_options', $params + ['value' => $value]);
                }
            }
        }
        upgrade_plugin_savepoint(true, 2026120700, 'format', 'buttons');
    }

    if ($oldversion < 2026120701) {
        // The separate section header is gone: the section title itself shows it (title_section_view).
        $DB->delete_records('course_format_options', ['format' => 'buttons', 'name' => 'btn_sectionheader']);
        upgrade_plugin_savepoint(true, 2026120701, 'format', 'buttons');
    }

    return true;
}
