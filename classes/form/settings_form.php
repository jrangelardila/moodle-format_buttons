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

use context;
use context_course;
use core_form\dynamic_form;
use format_buttons\local\colours;
use format_buttons\local\icons;
use moodle_url;

/**
 * "Customise buttons" form, opened in a modal from the course page.
 *
 * @package     format_buttons
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings_form extends dynamic_form {
    /** @var string[] Course options edited in the Appearance tab. */
    const APPEARANCE = ['selectform', 'selectoption', 'btn_labelmode', 'btn_iconnumber', 'btn_animation',
        'btn_sectiontheme', 'title_section_view', 'section_zero_ubication'];

    /** @var string[] Course colour options (free CSS colours, as before 2.0). */
    const COLOURS = ['bgcolor', 'colorfont', 'bgcolor_selected', 'fontcolor_selected'];

    /** @var \format_buttons|null Format instance, per request. */
    private ?\format_buttons $format = null;

    /**
     * The course format.
     *
     * @return \format_buttons
     */
    protected function get_format(): \format_buttons {
        if ($this->format === null) {
            // Autoloaded: course/lib.php is not loaded in AJAX requests.
            $this->format = \core_courseformat\base::instance($this->optional_param('courseid', 0, PARAM_INT));
            if (!$this->format instanceof \format_buttons) {
                throw new \moodle_exception('invalidcourseformat', 'error');
            }
        }
        return $this->format;
    }

    /**
     * Sections with a button (the delegated ones have none).
     *
     * @return \section_info[]
     */
    protected function get_sections(): array {
        return array_filter($this->get_format()->get_modinfo()->get_section_info_all(), fn($s) => !$s->is_delegated());
    }

    #[\Override]
    protected function get_context_for_dynamic_submission(): context {
        return context_course::instance($this->get_format()->get_courseid());
    }

    #[\Override]
    protected function check_access_for_dynamic_submission(): void {
        require_capability('format/buttons:customise', $this->get_context_for_dynamic_submission());
    }

    #[\Override]
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/course/view.php', ['id' => $this->get_format()->get_courseid()]);
    }

    #[\Override]
    public function definition() {
        $mform = $this->_form;
        $format = $this->get_format();
        $options = $format->course_format_options(true);

        $mform->addElement('hidden', 'courseid', $format->get_courseid());
        $mform->setType('courseid', PARAM_INT);

        // Each header is a tab (see amd local/settingsform).
        $mform->addElement('header', 'tab_appearance', get_string('tab_appearance', 'format_buttons'));
        foreach (self::APPEARANCE as $name) {
            $this->add_option($name, $options[$name]);
        }

        $mform->addElement('header', 'tab_colours', get_string('tab_colours', 'format_buttons'));
        foreach (self::COLOURS as $name) {
            $this->add_option($name, $options[$name]);
            $mform->setType($name, PARAM_TEXT);
        }

        $mform->addElement('header', 'tab_sections', get_string('tab_sections', 'format_buttons'));
        $mform->addElement('static', 'sections_help', '', get_string('tab_sections_help', 'format_buttons'));
        foreach ($this->get_sections() as $section) {
            $id = $section->id;
            $group = [
                $mform->createElement(
                    'text',
                    "s{$id}_label",
                    get_string('btn_label', 'format_buttons'),
                    ['size' => 6, 'maxlength' => 20, 'placeholder' => get_string('btn_label', 'format_buttons')]
                ),
                $mform->createElement(
                    'text',
                    "s{$id}_icon",
                    get_string('btn_icon', 'format_buttons'),
                    ['size' => 18, 'data-fb-icon' => 1, 'placeholder' => get_string('btn_icon', 'format_buttons')]
                ),
                $mform->createElement(
                    'text',
                    "s{$id}_color",
                    get_string('btn_color', 'format_buttons'),
                    ['size' => 8, 'data-fb-colour' => 1, 'placeholder' => get_string('btn_color', 'format_buttons')]
                ),
                $mform->createElement(
                    'text',
                    "s{$id}_selcolor",
                    get_string('btn_selcolor', 'format_buttons'),
                    ['size' => 8, 'data-fb-colour' => 1, 'placeholder' => get_string('btn_selcolor', 'format_buttons')]
                ),
            ];
            $mform->addGroup($group, "s{$id}", $format->get_section_name($section), ' ', false);
            foreach (['label', 'icon', 'color', 'selcolor'] as $field) {
                $mform->setType("s{$id}_{$field}", PARAM_TEXT);
            }
        }

        $maxgroups = (int) get_config('format_buttons', 'max_groups');
        if ($maxgroups) {
            $mform->addElement('header', 'tab_groups', get_string('tab_groups', 'format_buttons'));
            for ($i = 1; $i <= $maxgroups; $i++) {
                foreach (["group_sections{$i}", "group_title{$i}", "group_colorfont{$i}", "group_restart{$i}"] as $name) {
                    $this->add_option($name, $options[$name]);
                    if ($name === "group_restart{$i}") {
                        $mform->setType($name, PARAM_INT);
                    } else if ($name !== "group_sections{$i}") {
                        $mform->setType($name, PARAM_TEXT);
                    }
                }
            }
        }
    }

    #[\Override]
    public function definition_after_data() {
        global $PAGE;
        parent::definition_after_data();
        // Here, not in definition(): the modal only collects JS required while rendering.
        $PAGE->requires->js_call_amd('format_buttons/local/settingsform', 'init', ['#' . $this->_form->getAttribute('id')]);
    }

    /**
     * Adds the element of a course format option.
     *
     * @param string $name Option name.
     * @param array $option Option definition from course_format_options().
     */
    protected function add_option(string $name, array $option): void {
        $mform = $this->_form;
        $attributes = $option['element_attributes'] ?? [];
        if (in_array($name, self::COLOURS) || str_starts_with($name, 'group_colorfont')) {
            $attributes = [['data-fb-colour' => 1, 'size' => 10]];
        }
        $mform->addElement($option['element_type'] ?? 'text', $name, $option['label'], ...$attributes);
        if (isset($option['help'])) {
            $mform->addHelpButton($name, $option['help'], $option['help_component'] ?? 'format_buttons');
        }
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (self::COLOURS as $name) {
            if (trim($data[$name] ?? '') !== '' && colours::css($data[$name]) === '') {
                $errors[$name] = get_string('invalidcolour', 'format_buttons');
            }
        }
        foreach ($data as $name => $value) {
            if (str_starts_with($name, 'group_colorfont') && trim((string) $value) !== '' && colours::css($value) === '') {
                $errors[$name] = get_string('invalidcolour', 'format_buttons');
            }
        }
        foreach ($this->get_sections() as $section) {
            $id = $section->id;
            $icon = trim($data["s{$id}_icon"] ?? '');
            if ($icon !== '' && !icons::is_valid($icon)) {
                $errors["s{$id}"] = get_string('invalidicon', 'format_buttons');
            }
            foreach (['color', 'selcolor'] as $field) {
                $value = trim($data["s{$id}_{$field}"] ?? '');
                if ($value !== '' && colours::normalise($value) === '') {
                    $errors["s{$id}"] = get_string('invalidcolour', 'format_buttons');
                }
            }
            if (\core_text::strlen(trim($data["s{$id}_label"] ?? '')) > 20) {
                $errors["s{$id}"] = get_string('maximumchars', '', 20);
            }
        }
        return $errors;
    }

    #[\Override]
    public function set_data_for_dynamic_submission(): void {
        $format = $this->get_format();
        $data = ['courseid' => $format->get_courseid()] + $format->get_format_options();
        foreach ($this->get_sections() as $section) {
            foreach ($format->get_format_options($section) as $name => $value) {
                $data['s' . $section->id . '_' . substr($name, 4)] = $value;
            }
        }
        $this->set_data($data);
    }

    #[\Override]
    public function process_dynamic_submission() {
        $format = $this->get_format();
        $data = (array) $this->get_data();
        $courseoptions = array_intersect_key($data, $format->course_format_options());
        $changed = $format->update_course_format_options($courseoptions);
        foreach ($this->get_sections() as $section) {
            $sectiondata = ['id' => $section->id];
            foreach (['label', 'icon', 'color', 'selcolor'] as $field) {
                $sectiondata["btn_{$field}"] = trim($data["s{$section->id}_{$field}"] ?? '');
            }
            $changed = $format->update_section_format_options($sectiondata) || $changed;
        }
        if ($changed) {
            rebuild_course_cache($format->get_courseid(), true);
        }
        return ['changed' => $changed];
    }
}
