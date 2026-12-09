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
 * Main library of the Buttons course format: the format class and its callbacks.
 *
 * @package     format_buttons
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\inplace_editable;
use format_buttons\local\colours;
use format_buttons\local\icons;

/**
 * Buttons course format: the sections are shown as buttons above the selected section.
 */
class format_buttons extends core_courseformat\base
{
    /** @var string[] Course options added in 2.0, edited only with format/buttons:customise. */
    const CUSTOMISE_OPTIONS = ['btn_labelmode', 'btn_iconnumber', 'btn_animation', 'btn_sectiontheme'];

    /** @var string[] Course options with a free CSS colour. */
    const COLOUR_OPTIONS = ['colorfont', 'bgcolor', 'bgcolor_selected', 'fontcolor_selected'];

    /**
     * Creates the format instance without a single section: the buttons choose the displayed section.
     *
     * @param string $format
     * @param int $courseid
     * @throws \core\exception\coding_exception
     */
    protected function __construct($format, $courseid)
    {
        parent::__construct($format, $courseid);
        $this->set_sectionnum(null);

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
     * Activities can be indented.
     *
     * @return bool
     */
    public function uses_indentation(): bool
    {
        return true;
    }

    /**
     * The course index is shown.
     *
     * @return bool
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
     * The course editor uses reactive components.
     *
     * @return bool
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
     * @throws \core\exception\moodle_exception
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
     * Course options: colours, numbering, shape, titles, section 0, groups and the options added in 2.0.
     *
     * @param bool $foreditform
     * @return array
     * @throws coding_exception
     * @throws dml_exception
     */
    public function course_format_options($foreditform = false)
    {
        $courseformatoptionsedit['colorfont'] = array(
            'label' => get_string('colorfont', 'format_buttons'),
            'help' => 'colorfont',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'element_attributes' => [['data-fb-colour' => 1, 'size' => 10]],
            'default' => get_config('format_buttons', 'fontcolor')
        );

        $courseformatoptionsedit['bgcolor'] = array(
            'label' => get_string('bgcolor', 'format_buttons'),
            'help' => 'bgcolor',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'element_attributes' => [['data-fb-colour' => 1, 'size' => 10]],
            'default' => get_config('format_buttons', 'bgcolor')
        );

        $courseformatoptionsedit['bgcolor_selected'] = array(
            'label' => get_string('bgcolor_selected', 'format_buttons'),
            'help' => 'bgcolor',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'element_attributes' => [['data-fb-colour' => 1, 'size' => 10]],
            'default' => get_config('format_buttons', 'bgcolor_selected')
        );

        $courseformatoptionsedit['fontcolor_selected'] = array(
            'label' => get_string('fontcolor_selected', 'format_buttons'),
            'help' => 'colorfont',
            'help_component' => 'format_buttons',
            'element_type' => 'text',
            'element_attributes' => [['data-fb-colour' => 1, 'size' => 10]],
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
            'default' => '1',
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

        $max_groups = get_config('format_buttons', 'max_groups');
        if ($max_groups != 0) {
            $max_sections = count($this->get_sections());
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

                $courseformatoptionsedit['group_colorfont' . ($i + 1)] = array(
                    'label' => get_string('color_gruping', 'format_buttons', $i + 1),
                    'help' => 'colorfont',
                    'help_component' => 'format_buttons',
                    'element_type' => 'text',
                    'element_attributes' => [['data-fb-colour' => 1, 'size' => 10]],
                );

                $courseformatoptionsedit['group_restart' . ($i + 1)] = [
                    'label' => get_string('restart_gruping', 'format_buttons', $i + 1),
                    'help' => 'restart_gruping',
                    'help_component' => 'format_buttons',
                    'element_type' => 'select',
                    'default' => '1',
                    'type' => PARAM_INT,
                    'element_attributes' => [['1' => get_string('yes'), '0' => get_string('no')]],
                ];
            }
        }

        // Options added in 2.0. Their defaults are for new courses; the upgrade keeps the old look in existing ones.
        $yesno = [['0' => get_string('no'), '1' => get_string('yes')]];
        $courseformatoptionsedit['btn_labelmode'] = [
            'label' => get_string('btn_labelmode', 'format_buttons'),
            'help' => 'btn_labelmode',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => 'number',
            'type' => PARAM_ALPHAEXT,
            'element_attributes' => [[
                'number' => get_string('labelmode_number', 'format_buttons'),
                'number_name' => get_string('labelmode_number_name', 'format_buttons'),
                'name' => get_string('labelmode_name', 'format_buttons'),
            ]],
        ];
        $courseformatoptionsedit['btn_iconnumber'] = [
            'label' => get_string('btn_iconnumber', 'format_buttons'),
            'help' => 'btn_iconnumber',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => '0',
            'type' => PARAM_INT,
            'element_attributes' => $yesno,
        ];
        $courseformatoptionsedit['btn_animation'] = [
            'label' => get_string('btn_animation', 'format_buttons'),
            'help' => 'btn_animation',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => 'subtle',
            'type' => PARAM_ALPHA,
            'element_attributes' => [[
                'none' => get_string('animation_none', 'format_buttons'),
                'subtle' => get_string('animation_subtle', 'format_buttons'),
                'lively' => get_string('animation_lively', 'format_buttons'),
            ]],
        ];
        $courseformatoptionsedit['btn_sectiontheme'] = [
            'label' => get_string('btn_sectiontheme', 'format_buttons'),
            'help' => 'btn_sectiontheme',
            'help_component' => 'format_buttons',
            'element_type' => 'select',
            'default' => '1',
            'type' => PARAM_INT,
            'element_attributes' => $yesno,
        ];

        return $courseformatoptionsedit;
    }

    /**
     * Options of each section: its button label, icon and colours.
     *
     * They are cached in the course modinfo, so the buttons are rendered without extra queries.
     *
     * @param bool $foreditform
     * @return array
     */
    public function section_format_options($foreditform = false) {
        $options = [
            'btn_label' => ['type' => PARAM_TEXT, 'default' => '', 'cache' => true, 'cachedefault' => ''],
            'btn_icon' => ['type' => PARAM_TEXT, 'default' => '', 'cache' => true, 'cachedefault' => ''],
            'btn_color' => ['type' => PARAM_TEXT, 'default' => '', 'cache' => true, 'cachedefault' => ''],
            'btn_selcolor' => ['type' => PARAM_TEXT, 'default' => '', 'cache' => true, 'cachedefault' => ''],
        ];
        if ($foreditform) {
            $attributes = [
                'btn_label' => ['maxlength' => 20, 'size' => 10],
                'btn_icon' => ['data-fb-icon' => 1, 'size' => 20],
                'btn_color' => ['data-fb-colour' => 1, 'size' => 10],
                'btn_selcolor' => ['data-fb-colour' => 1, 'size' => 10],
            ];
            foreach ($options as $name => $option) {
                $options[$name] += [
                    'label' => get_string($name, 'format_buttons'),
                    'help' => $name,
                    'help_component' => 'format_buttons',
                    'element_type' => 'text',
                    'element_attributes' => [$attributes[$name]],
                ];
            }
        }
        return $options;
    }

    /**
     * Whether the current user can change the options added in 2.0.
     *
     * @return bool
     */
    public function can_customise(): bool {
        global $USER;
        // CLI scripts without a user (upgrade, admin tools) are trusted.
        if (CLI_SCRIPT && empty($USER->id)) {
            return true;
        }
        $context = $this->courseid ? context_course::instance($this->courseid) : context_system::instance();
        return has_capability('format/buttons:customise', $context);
    }

    /**
     * Drops invalid colours and icons, and the 2.0 options of users who cannot customise the buttons.
     *
     * @param array $rawdata
     * @param int|null $sectionid
     * @return array
     */
    protected function validate_format_options(array $rawdata, ?int $sectionid = null): array {
        $data = parent::validate_format_options($rawdata, $sectionid);
        $customise = $this->can_customise();
        foreach ($data as $name => $value) {
            $value = trim((string) $value);
            if ($sectionid) {
                if (!$customise) {
                    unset($data[$name]);
                } else if (in_array($name, ['btn_color', 'btn_selcolor'])) {
                    $colour = colours::normalise($value);
                    if ($value !== '' && $colour === '') {
                        unset($data[$name]);
                    } else {
                        $data[$name] = $colour;
                    }
                } else if ($name === 'btn_icon' && $value !== '' && !icons::is_valid($value)) {
                    unset($data[$name]);
                } else if ($name === 'btn_label') {
                    $data[$name] = core_text::substr($value, 0, 20);
                }
            } else if (in_array($name, self::CUSTOMISE_OPTIONS) && !$customise) {
                unset($data[$name]);
            } else if ($this->is_colour_option($name) && $value !== '' && colours::css($value) === '') {
                unset($data[$name]);
            }
        }
        return $data;
    }

    /**
     * Checks the colours of the course edit form.
     *
     * @param array $data
     * @param array $files
     * @param array $errors
     * @return array
     */
    public function edit_form_validation($data, $files, $errors) {
        $errors = [];
        foreach ($data as $name => $value) {
            if ($this->is_colour_option($name) && trim((string) $value) !== '' && colours::css($value) === '') {
                $errors[$name] = get_string('invalidcolour', 'format_buttons');
            }
        }
        return $errors;
    }

    /**
     * Whether a course option holds a free CSS colour.
     *
     * @param string $name
     * @return bool
     */
    protected function is_colour_option(string $name): bool {
        return in_array($name, self::COLOUR_OPTIONS) || str_starts_with($name, 'group_colorfont');
    }

    /**
     * Edit section form, with the checks of the button options.
     *
     * @param mixed $action
     * @param array $customdata
     * @return \format_buttons\form\editsection_form
     */
    public function editsection_form($action, $customdata = []) {
        global $CFG;
        require_once($CFG->dirroot . '/course/editsection_form.php');
        if (!array_key_exists('course', $customdata)) {
            $customdata['course'] = $this->get_course();
        }
        return new \format_buttons\form\editsection_form($action, $customdata);
    }

    /**
     * Deletes a section, as the base format does.
     *
     * @param int|stdClass|section_info $sectionornum
     * @param bool $forcedeleteifnotempty
     * @return bool
     */
    public function delete_section($sectionornum, $forcedeleteifnotempty = false)
    {
        return parent::delete_section($sectionornum, $forcedeleteifnotempty);
    }

    /**
     * No blocks are added to new courses.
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
     * Activities can be available but not shown on the course page (stealth).
     *
     * @param stdClass|cm_info $cm
     * @param stdClass|section_info $section
     * @return bool
     */
    public function allow_stealth_module_visibility($cm, $section)
    {
        return true;
    }

    /**
     * Course and section edit form elements, with the colour and icon pickers.
     *
     * Users who cannot customise the buttons do not get the options added in 2.0.
     *
     * @param MoodleQuickForm $mform
     * @param bool $forsection
     * @return array
     * @throws dml_exception
     */
    public function create_edit_form_elements(&$mform, $forsection = false) {
        global $COURSE;
        $elements = parent::create_edit_form_elements($mform, $forsection);

        global $PAGE;
        // Only users who can customise the buttons see the options added in 2.0.
        if (!$this->can_customise()) {
            $names = $forsection ? array_keys($this->section_format_options()) : self::CUSTOMISE_OPTIONS;
            foreach ($elements as $key => $element) {
                if (in_array($element->getName(), $names)) {
                    $mform->removeElement($element->getName());
                    unset($elements[$key]);
                }
            }
            $elements = array_values($elements);
        }
        $PAGE->requires->js_call_amd('format_buttons/local/settingsform', 'init', ['#' . $mform->getAttribute('id')]);

        if (!$forsection && (empty($COURSE->id) || $COURSE->id == SITEID)) {
            // New courses are created with the site default number of sections, as in format_topics.
            $courseconfig = get_config('moodlecourse');
            $element = $mform->addElement('hidden', 'numsections');
            $mform->setType('numsections', PARAM_INT);
            $mform->setDefault('numsections', $courseconfig->numsections);
            array_unshift($elements, $element);
        }

        return $elements;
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

/**
 * Adds "Customise buttons" to the course menu.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context $context
 */
function format_buttons_extend_navigation_course(navigation_node $navigation, stdClass $course, context $context) {
    if ($course->format !== 'buttons' || !has_capability('format/buttons:customise', $context)) {
        return;
    }
    $navigation->add(
        get_string('customise', 'format_buttons'),
        new moodle_url('/course/view.php', ['id' => $course->id, 'fbcustomise' => 1]),
        navigation_node::TYPE_SETTING,
        null,
        'format_buttons_customise',
        new pix_icon('t/edit', '')
    );
}
