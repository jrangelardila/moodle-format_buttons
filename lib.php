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
 * Main class and callbacks of the Buttons course format.
 *
 * @package     format_buttons
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\inplace_editable;

/**
 * Buttons course format: one button per section, showing one section at a time.
 *
 * @package     format_buttons
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class format_buttons extends core_courseformat\base
{
    /**
     * Constructor: no section is selected by default.
     *
     * @param string $format
     * @param int $courseid
     * @throws moodle_exception
     */
    protected function __construct($format, $courseid)
    {
        parent::__construct($format, $courseid);

        global $CFG;

        if (version_compare($CFG->version, '2024040100', '>=')) {
            // Moodle 4.4 and above.
            $this->set_sectionnum(null);
        } else {
            // Moodle 4.3 and below.
            $this->set_section_number(0);
        }
    }

    /**
     * URL of a section: the course page with that section selected.
     *
     * The anchor points to the buttons bar instead of the section, so after adding a section or
     * following a section link the buttons stay visible below the fixed navigation bar.
     *
     * @param int|stdClass|section_info|null $section
     * @param array $options
     * @return null|moodle_url
     */
    public function get_view_url($section, $options = [])
    {
        $url = parent::get_view_url($section, $options);
        $sectionno = is_object($section) ? $section->section : $section;
        if ($url && $url->get_path() === (new moodle_url('/course/view.php'))->get_path() && $sectionno !== null
                && empty($options['navigation']) && !array_key_exists('sr', $options)) {
            $url->set_anchor('format-buttons-nav');
        }
        return $url;
    }

    /**
     * Returns true if this course format uses sections.
     *
     * @return bool
     */
    public function uses_sections()
    {
        return true;
    }


    /**
     * Whether this format allows activities to be indented.
     *
     * @return bool
     */
    public function uses_indentation(): bool
    {
        return true;
    }

    /**
     * Whether this format uses the course index.
     *
     * @return true
     */
    public function uses_course_index()
    {
        return true;
    }

    /**
     * Returns the information about the ajax support in the given source format.
     *
     * The returned object's property (boolean)capable indicates that
     * the course format supports Moodle course ajax features.
     *
     * @return stdClass
     */
    public function supports_ajax()
    {
        $ajaxsupport = new stdClass();
        $ajaxsupport->capable = true;
        return $ajaxsupport;
    }

    /**
     * Whether this format uses the reactive course editor components.
     *
     * @return true
     */
    public function supports_components()
    {
        return true;
    }

    /**
     * Whether this format allows to delete sections.
     *
     * Do not call this function directly, instead use {@link course_can_delete_section()}
     *
     * @param int|stdClass|section_info $section
     * @return bool
     */
    public function can_delete_section($section)
    {
        return true;
    }

    /**
     * Indicates whether the course format supports the creation of a news forum.
     *
     * @return bool
     */
    public function supports_news()
    {
        return true;
    }

    /**
     * Returns the display name of the given section that the course prefers.
     *
     * This method is required for inplace section name editor.
     *
     * @param int|stdClass $section Section object from database or just field section.section
     * @return string Display name that the course format prefers, e.g. "Topic 2"
     */
    public function get_section_name($section)
    {
        $section = $this->get_section($section);
        if ((string)$section->name !== '') {
            return format_string(
                $section->name,
                true,
                ['context' => context_course::instance($this->courseid)]
            );
        } else {
            return $this->get_default_section_name($section);
        }
    }

    /**
     * Course format options: colours, numbering, shape, alignment, groups and section 0 position.
     *
     * @param $foreditform
     * @return array
     * @throws coding_exception
     * @throws dml_exception
     */
    public function course_format_options($foreditform = false)
    {
        global $PAGE;

        $courseformatoptionsedit['colorfont'] = array(
            'label' => get_string('colorfont', 'format_buttons'),
            'help' => 'colorfont',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'default' => get_config('format_buttons', 'fontcolor')
        );

        $courseformatoptionsedit['bgcolor'] = array(
            'label' => get_string('bgcolor', 'format_buttons'),
            'help' => 'bgcolor',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'default' => get_config('format_buttons', 'bgcolor')
        );

        $courseformatoptionsedit['bgcolor_selected'] = array(
            'label' => get_string('bgcolor_selected', 'format_buttons'),
            'help' => 'bgcolor',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'default' => get_config('format_buttons', 'bgcolor_selected')
        );

        $courseformatoptionsedit['fontcolor_selected'] = array(
            'label' => get_string('fontcolor_selected', 'format_buttons'),
            'help' => 'colorfont',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'default' => get_config('format_buttons', 'fontcolor_selected')
        );

        $opt = get_config('format_buttons', 'selectoption');
        $courseformatoptionsedit['selectoption'] = array(
            'label' => get_string('selectoption', 'format_buttons'),
            'help' => 'selectoption',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => $opt,
            'element_attributes' => array(
                array(
                    'number' => get_string('option1', 'format_buttons'),
                    'leter_lowercase' => get_string('option2', 'format_buttons'),
                    'leter_uppercase' => get_string('option3', 'format_buttons'),
                    'roman_numbers' => get_string('option4', 'format_buttons')
                )
            )
        );
        $opt = get_config('format_buttons', 'selectbuttonalignment');
        $courseformatoptionsedit['selectbuttonalignment'] = array(
            'label' => get_string('selectbuttonalignment', 'format_buttons'),
            'help' => 'selectbuttonalignment',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'type' => PARAM_ALPHA,
            'default' => $opt,
            'element_attributes' => array(
                array(
                    'start' => get_string('selectbuttonalignmentleft', 'format_buttons'),
                    'center' => get_string('selectbuttonalignmentcenter', 'format_buttons'),
                    'end' => get_string('selectbuttonalignmentright', 'format_buttons'),
                )
            )
        );

        $courseformatoptionsedit['selectform'] = array(
            'label' => get_string('selectform', 'format_buttons'),
            'help' => 'selectform',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => 'rounded',
            'element_attributes' => array(
                array(
                    'square' => get_string('square', 'format_buttons'),
                    'rounded' => get_string('rounded', 'format_buttons'),
                )
            )
        );

        $courseformatoptionsedit['title_section_view'] = array(
            'label' => get_string('title_section_view', 'format_buttons'),
            'help' => 'title_section_view',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => '0',
            'element_attributes' => array(
                array(
                    '0' => get_string('no'),
                    '1' => get_string('yes'),
                )
            )
        );

        $courseformatoptionsedit['section_zero_ubication'] = array(
            'label' => get_string('section_zero_ubication', 'format_buttons'),
            'help' => 'section_zero_ubication',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => '0',
            'element_attributes' => array(
                array(
                    '0' => get_string('no'),
                    '1' => get_string('yes'),
                )
            )
        );

        $courseformatoptionsedit['group_numbering_reset'] = array(
            'label' => get_string('group_numbering_reset', 'format_buttons'),
            'help' => 'group_numbering_reset',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => '1',
            'element_attributes' => array(
                array(
                    '1' => get_string('numbering_reset', 'format_buttons'),
                    '0' => get_string('numbering_continuous', 'format_buttons'),
                )
            )
        );

        $max_groups = get_config('format_buttons', 'max_groups');
        if ($max_groups != 0) {
            $max_sections = $this->get_max_sections();
            $numbers = range(0, $max_sections);

            for ($i = 0; $i < $max_groups; $i++) {
                $courseformatoptionsedit['group_sections' . ($i + 1)] = array(
                    'label' => get_string('sections_gruping', 'format_buttons', $i + 1),
                    'help' => 'sections_gruping',
                    'help_component' => 'format_buttons',
                    'element_type' => 'select',
                    'default' => '0',
                    'element_attributes' => array(
                        $numbers
                    )
                );

                $courseformatoptionsedit['group_title' . ($i + 1)] = array(
                    'label' => get_string('title_gruping', 'format_buttons', $i + 1),
                    'help' => 'title_gruping',
                    'help_component' => 'format_buttons',
                    'element_type' => 'text',
                );

                $courseformatoptionsedit['group_bgcolor' . ($i + 1)] = array(
                    'label' => get_string('color_gruping', 'format_buttons', $i + 1),
                    'help' => 'bgcolor',
                    'help_component' => 'format_buttons',
                    'element_type' => 'text',
                );
            }
        }

        return $courseformatoptionsedit;
    }

    /**
     * Delete a section.
     *
     * @param $section
     * @param $forcedeleteifnotempty
     * @return bool
     */
    public function delete_section($section, $forcedeleteifnotempty = false)
    {
        return parent::delete_section($section, $forcedeleteifnotempty);
    }

    /**
     * Default blocks: none.
     *
     * @return array[]
     */
    public function get_default_blocks()
    {
        return [
            BLOCK_POS_LEFT => [],
            BLOCK_POS_RIGHT => [],
        ];
    }

    /**
     * Allow activities to be available but not shown on the course page (stealth).
     *
     * @param $cm
     * @param $section
     * @return true
     */
    public function allow_stealth_module_visibility($cm, $section)
    {
        return true;
    }
}

/**
 * Implements callback inplace_editable() allowing to edit values in-place.
 *
 * This method is required for inplace section name editor.
 *
 * @param string $itemtype
 * @param int $itemid
 * @param mixed $newvalue
 * @return inplace_editable
 * @throws dml_exception
 */
function format_buttons_inplace_editable($itemtype, $itemid, $newvalue)
{
    global $DB, $CFG;
    require_once($CFG->dirroot . '/course/lib.php');
    if ($itemtype === 'sectionname' || $itemtype === 'sectionnamenl') {
        $section = $DB->get_record_sql(
            'SELECT s.* FROM {course_sections} s JOIN {course} c ON s.course = c.id WHERE s.id = ? AND c.format = ?',
            [$itemid, 'buttons'],
            MUST_EXIST
        );
        $format = core_courseformat\base::instance($section->course);
        return $format->inplace_editable_update_section_name($section, $itemtype, $newvalue);
    }
}
