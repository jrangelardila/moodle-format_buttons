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

namespace format_buttons\form;

use format_buttons\local\colours;
use format_buttons\local\icons;

/**
 * Edit section form: checks the button options, and hides them in subsections, which have no button.
 *
 * @package     format_buttons
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class editsection_form extends \editsection_form {
    #[\Override]
    public function definition_after_data() {
        parent::definition_after_data();
        $mform = $this->_form;
        $section = $this->_customdata['cs'] ?? null;
        if ($section && !empty($section->component)) {
            foreach (['btn_label', 'btn_icon', 'btn_color', 'btn_selcolor'] as $name) {
                if ($mform->elementExists($name)) {
                    $mform->removeElement($name);
                }
            }
        }
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $icon = trim($data['btn_icon'] ?? '');
        if ($icon !== '' && !icons::is_valid($icon)) {
            $errors['btn_icon'] = get_string('invalidicon', 'format_buttons');
        }
        foreach (['btn_color', 'btn_selcolor'] as $name) {
            $value = trim($data[$name] ?? '');
            if ($value !== '' && colours::normalise($value) === '') {
                $errors[$name] = get_string('invalidcolour', 'format_buttons');
            }
        }
        return $errors;
    }
}
