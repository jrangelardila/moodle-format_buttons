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
 * Course content of the Buttons format: the section buttons and the selected section.
 *
 * @package     format_buttons
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_buttons\output\courseformat;

use cache;
use core\exception\moodle_exception;
use core_courseformat\base as course_format;
use core_courseformat\output\local\content as content_base;
use format_buttons\local\colours;
use format_buttons\local\icons;
use moodle_url;
use stdClass;

/**
 * Course content of the Buttons format.
 *
 * Exports the sections as buttons, grouped and coloured as set in the course settings, and the
 * selected section below them.
 */
class content extends content_base
{
    /**
     * All sections
     * @var
     */
    private $array_sections;
    /**
     * @var string
     */
    private $form_btn;
    /**
     * @var int|null Number of the section displayed below the buttons (null when the user can open none).
     */
    private $selected_section;

    /**
     * @var int|null Number of the section whose button is selected and whose neighbours are linked: the selected
     * section, or the parent section when a subsection is displayed.
     */
    private $button_section;

    /**
     * Loads the sections of the course and the section to display.
     *
     * @param course_format $format Course format instance.
     * @throws moodle_exception
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function __construct(course_format $format)
    {
        parent::__construct($format);

        $this->sectionclass = 'format_buttons\\output\\courseformat\\content\\section';
        $this->sectionselectorclass = 'format_buttons\\output\\courseformat\\content\\sectionselector';
        $this->sectionnavigationclass = 'format_buttons\\output\\courseformat\\content\\sectionnavigation';

        //rounded btns
        $this->form_btn = match ($format->get_course()->selectform) {
            'rounded' => 'rounded',
            default => 'square',
        };

        $this->selected_section = $this->find_selected_section();
        $this->button_section = $this->selected_section;
        if ($this->selected_section !== null) {
            $selected = $this->format->get_modinfo()->get_section_info($this->selected_section);
            $parent = $selected->is_delegated() ? $selected->get_component_instance()?->get_parent_section() : null;
            if ($parent) {
                $this->button_section = (int) $parent->sectionnum;
            }
        }
        $this->set_array_sections();
    }

    /**
     * Whether a section has a button: delegated sections (subsections) have none, and section 0 has one only when
     * the course settings place it among the buttons.
     *
     * @param \section_info $section
     * @return bool
     */
    private function has_button(\section_info $section): bool
    {
        if ($section->is_delegated()) {
            return false;
        }
        return $section->sectionnum != 0 || !empty($this->format->get_course()->section_zero_ubication);
    }

    /**
     * Number of the section to display below the buttons.
     *
     * The section of the page (course/section.php), else the last section the user opened in the course while they
     * can still open it, else the first section the user can open.
     *
     * @return int|null Null when the user cannot open any section with a button.
     */
    private function find_selected_section(): ?int
    {
        $modinfo = $this->format->get_modinfo();

        // The section of the page; section 0 is already displayed above the buttons unless it has a button.
        if ($this->format->get_sectionid() !== null) {
            $pagesection = $modinfo->get_section_info_by_id($this->format->get_sectionid());
            if ($pagesection && ($pagesection->is_delegated() || $this->has_button($pagesection))) {
                return $pagesection->sectionnum;
            }
        }

        $lastid = $this->get_last_section_access();
        if ($lastid) {
            $last = $modinfo->get_section_info_by_id($lastid);
            if ($last && $last->uservisible && $this->has_button($last)) {
                return $last->sectionnum;
            }
        }

        foreach ($modinfo->get_section_info_all() as $section) {
            if ($section->uservisible && $this->has_button($section)) {
                return $section->sectionnum;
            }
        }
        return null;
    }

    /**
     * Get template
     *
     * @param \renderer_base $renderer
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string
    {
        return 'format_buttons/local/content';
    }

    /**
     * Export data for template
     *
     * @param \renderer_base $output
     * @return object
     * @throws \moodle_exception
     */
    public function export_for_template(\renderer_base $output)
    {
        $format = $this->format;
        $modinfo = $format->get_modinfo();
        // The displayed section is rendered as in the course page (with its collapse toggle and its full menu), not
        // as the single section page of core.
        $format->set_sectionnum(null);

        if ($this->selected_section !== null) {
            $this->save_last_section_access($modinfo->get_section_info($this->selected_section)->id);
        }
        $exportsection = $this->get_export_section($output);
        $course = $format->get_course();
        $animation = in_array($course->btn_animation ?? 'none', ['subtle', 'lively']) ? $course->btn_animation : '';
        $labelmode = in_array($course->btn_labelmode ?? '', ['number_name', 'name']) ? $course->btn_labelmode : 'number';

        $data = (object)[
            'title' => $format->page_title(), // This method should be in the course_format class.
            'initialsection' => $this->get_initialsection($output),
            'sections' => $exportsection ? [$exportsection] : [],
            'format' => $format->get_format(),
            'all_sections' => $this->array_sections,
            // Shape of the buttons (rounded or square); the colours are validated per button in set_array_sections().
            'form_btn' => $this->form_btn,
            // Id of the displayed section, so the page can follow it when the sections change (amd local/content).
            'selectedsectionid' => $this->selected_section !== null ? $modinfo->get_section_info($this->selected_section)->id : 0,
            'canviewhidden' => has_capability('moodle/course:viewhiddensections', $format->get_context()),
            'singlesection' => null,
            'labelmode' => $labelmode,
            'tooltips' => $labelmode !== 'name',
            'labelcaption' => $labelmode === 'number_name',
            'labelname' => $labelmode === 'name',
            'animation' => $animation,
            'courseid' => $course->id,
        ];
        // Cross-fade between the pages of the course: only on this format's pages, as it applies to the whole document.
        if ($animation) {
            $data->transitionscss = (new moodle_url('/course/format/buttons/css/transitions.css',
                ['v' => filemtime(__DIR__ . '/../../../css/transitions.css')]))->out(false);
        }
        // The bundled Bootstrap Icons stylesheet, only if a button uses it.
        foreach ($this->array_sections as $info) {
            if (!empty($info->body) && !empty($info->iconbi)) {
                $data->bootstrapcss = icons::bootstrap_css_url()->out(false);
                break;
            }
        }
        if ($format->can_customise()) {
            $data->cancustomise = true;
            $data->customiseinline = $format->show_editor();
            $data->autocustomise = optional_param('fbcustomise', 0, PARAM_BOOL);
        }
        if (!empty($course->btn_sectionheader) && $this->button_section !== null) {
            $data->sectionheader = $this->export_section_header();
        }

        if ($this->hasaddsection) {
            $addsection = new $this->addsectionclass($format);
            $data->numsections = $addsection->export_for_template($output);
        }

        if ($format->show_editor()) {
            $bulkedittools = new $this->bulkedittoolsclass($format);
            $data->bulkedittools = $bulkedittools->export_for_template($output);
        }
        //If there is a img to init sections, return data
        $file_setting = get_config('format_buttons', 'image_sections');
        if ($file_setting != "") {
            $data->image_init_sectios = $this->get_content_file('format_buttons_file', $file_setting);
        }
        // Previous and next sections and the section selector, around the section of the selected button.
        if ($this->button_section !== null) {
            $sectionnavigation = new $this->sectionnavigationclass($format, $this->button_section);
            $data->sectionnavigation = $sectionnavigation->export_for_template($output);
            $sectionselector = new $this->sectionselectorclass($format, $sectionnavigation);
            $data->sectionselector = $sectionselector->export_for_template($output);
            if (!empty($course->btn_sectionheader)) {
                // Previous and next sections as cards, with their button label or icon.
                $selector = $data->sectionselector;
                $selector->cards = true;
                foreach (['previous', 'next'] as $side) {
                    $num = $selector->{$side . 'num'} ?? null;
                    $button = $num !== null ? $this->find_button($num) : null;
                    if ($button) {
                        $selector->{$side . 'button'} = $button;
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Use in reemplace to export_sections
     *
     * @param \renderer_base $output
     * @return stdClass|null The selected section, or null when the user cannot open any section.
     * @throws \core\exception\coding_exception
     * @throws \moodle_exception
     */
    public function get_export_section($output)
    {
        if ($this->selected_section === null) {
            return null;
        }
        $modinfo = $this->format->get_modinfo();
        $sectioninfo = $modinfo->get_section_info($this->selected_section);
        $sectionclass = $this->format->get_output_classname('content\\section');
        $sectionoutput = new $sectionclass($this->format, $sectioninfo);
        $data = $sectionoutput->export_for_template($output);
        // The section below the buttons is the one selected with them: it is always shown, so it cannot be collapsed.
        $data->nocollapse = true;
        $data->collapsemenu = false;
        return $data;
    }

    /**
     * Return section 0
     *
     * @param $output
     * @return mixed
     * @throws \core\exception\coding_exception
     * @throws \moodle_exception
     */
    public function get_initialsection($output)
    {
        $course = $this->format->get_course();
        if ($course->section_zero_ubication) {
            return null;
        }
        $modinfo = get_fast_modinfo($course);
        $sectioninfo = $modinfo->get_section_info(0);
        $sectionclass = $this->format->get_output_classname('content\\section');
        $sectionoutput = new $sectionclass($this->format, $sectioninfo);
        $data = $sectionoutput->export_for_template($output);
        // Only this section can be collapsed, so "Collapse all" would do the same as its own toggle. Besides, it would
        // also collapse, in the course state, the section below the buttons, which has no toggle.
        $data->collapsemenu = false;
        return $data;
    }

    /**
     * Set array sections
     *
     * @throws moodle_exception
     * @throws \coding_exception
     * @throws \dml_exception
     */
    private function set_array_sections()
    {
        $format = $this->format;
        $course = $format->get_course();
        $canviewhidden = has_capability('moodle/course:viewhiddensections', $format->get_context());

        $array_sections = array();

        // All the sections except the delegated ones (subsections), which are shown inside their parent section.
        foreach ($format->get_modinfo()->get_section_info_all() as $section) {
            if ($section->is_delegated()) {
                continue;
            }
            $info = new \stdClass();
            $info->id = $section->id;
            // Section 0 is in the list (the numbering and the groups count it) but has a button only if set so.
            if ($section->sectionnum != 0 || $course->section_zero_ubication) {
                $info->body = true;
            }
            //Ad class selected
            if ($this->button_section !== null && (int) $section->sectionnum === $this->button_section) {
                $info->selected = true;
            }

            $url = new moodle_url("/course/section.php", array(
                'id' => $section->id
            ));
            $url->set_anchor("section-$section->sectionnum");
            $info->url = $url->out();
            $info->namesection = $section->sectionnum;
            $info->sectionnum = (int) $section->sectionnum;
            // Full name of the section, for the accessible label and the tooltip of the button.
            $info->sectionname = $format->get_section_name($section);
            $info->ownlabel = trim((string) ($section->btn_label ?? ''));
            $icon = (string) ($section->btn_icon ?? '');
            // An icon removed from the catalogue (a library update) falls back to the number.
            if ($icon !== '' && icons::is_valid($icon)) {
                $info->icon = icons::css_classes($icon);
                $info->iconbi = icons::is_bootstrap($icon);
            }
            $info->owncolour = colours::normalise($section->btn_color ?? '');
            $info->selcolour = colours::normalise($section->btn_selcolor ?? '');
            // Hidden sections: users who can see them (teachers) see them marked as hidden. The sections the user
            // cannot open are disabled, as course/section.php refuses them, except those restricted with a visible
            // condition, which open the page that explains the restriction.
            if (!$section->visible && $canviewhidden) {
                $info->ishidden = true;
            } else if (!$section->uservisible && !($section->visible && $section->availableinfo)) {
                $info->disabled = true;
            }

            $array_sections[] = $info;
        }

        switch ($course->selectoption) {
            case 'leter_lowercase':
                $array_sections = $this->leter_lowercase($array_sections);
                break;
            case 'leter_uppercase':
                $array_sections = $this->leter_uppercase($array_sections);
                break;
            case 'roman_numbers':
                $array_sections = $this->roman_numbers($array_sections);
                break;
            default:
                //default
                break;
        }

        $array_sections = $this->agruping_sections($array_sections, $course);

        $index = 0;
        foreach ($array_sections as $info) {
            // Colours: the section's own colour, else the group or course colours (as before 2.0). A selected button
            // with its own colour keeps it and gets a ring, unless the section sets a colour for the selected state.
            $colour = $info->owncolour;
            if (!empty($info->selected) && $info->selcolour) {
                $colour = $info->selcolour;
            }
            if ($colour) {
                $info->bg = $colour;
                $info->fg = colours::text_on($colour);
                $info->accent = $colour;
                $info->ringed = !empty($info->selected);
            } else if (!empty($info->selected)) {
                $info->bg = colours::css($course->bgcolor_selected ?? '');
                $info->fg = colours::css($course->fontcolor_selected ?? '');
            } else {
                $info->bg = colours::css($info->groupbg ?? '') ?: colours::css($course->bgcolor ?? '');
                $info->fg = colours::css($course->colorfont ?? '');
            }
            // Text of the button: its own label, else the numbering. The number goes in a badge next to an icon.
            if ($info->ownlabel !== '') {
                $info->namesection = $info->ownlabel;
            }
            if (!empty($info->icon) && !empty($course->btn_iconnumber)) {
                $info->badge = $info->namesection;
            }
            if (!empty($info->body)) {
                // Order of the button, for the staggered entrance (capped, so the last ones do not wait long).
                $info->order = min($index++, 12);
            }
        }

        $this->array_sections = $array_sections;
    }

    /**
     * A colour set in the course or plugin settings, if it is a valid CSS colour.
     *
     * The values are typed by teachers and go into a style attribute, so anything that is not a plain colour
     * (hex, name, rgb()/hsl()) is ignored and the button keeps the default colour of the stylesheet.
     *
     * @param string $value Colour typed in the settings.
     * @return string The colour, or an empty string.
     */
    private static function css_colour(string $value): string {
        return colours::css($value);
    }

    /**
     * The exported button of a section.
     *
     * @param int $sectionnum
     * @return stdClass|null
     */
    private function find_button(int $sectionnum): ?stdClass {
        foreach ($this->array_sections as $info) {
            if (!empty($info->body) && $info->sectionnum === $sectionnum) {
                return $info;
            }
        }
        return null;
    }

    /**
     * Header of the selected section: position, name, icon and completion progress.
     *
     * @return stdClass|null
     */
    private function export_section_header(): ?stdClass {
        global $USER;
        $buttons = array_values(array_filter($this->array_sections, fn($info) => !empty($info->body)));
        $button = $this->find_button($this->button_section);
        if (!$button) {
            return null;
        }
        $modinfo = $this->format->get_modinfo();
        $section = $modinfo->get_section_info($this->selected_section);
        $header = (object) [
            'button' => $button,
            'name' => $this->format->get_section_name($section),
            'position' => get_string('sectionof', 'format_buttons', (object) [
                'index' => array_search($button, $buttons, true) + 1,
                'total' => count($buttons),
            ]),
            'accent' => $button->accent ?? '',
        ];
        // Completion of the activities of the displayed section, for students.
        $completion = new \completion_info($this->format->get_course());
        if ($completion->is_enabled() && $completion->is_tracked_user($USER->id)) {
            $total = $complete = 0;
            foreach ($modinfo->get_sections()[$section->sectionnum] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (!$cm->uservisible || $completion->is_enabled($cm) == COMPLETION_TRACKING_NONE) {
                    continue;
                }
                $total++;
                $state = $completion->get_data($cm, true, $USER->id)->completionstate;
                if (in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS])) {
                    $complete++;
                }
            }
            if ($total) {
                $header->progress = (object) [
                    'complete' => $complete,
                    'total' => $total,
                    'percent' => round($complete * 100 / $total),
                    'text' => get_string('sectionprogress', 'format_buttons', (object) [
                        'complete' => $complete,
                        'total' => $total,
                    ]),
                ];
            }
        }
        return $header;
    }

    /**
     * lowercase leter
     *
     * @param array $array_sections
     * @return array
     */
    private function leter_lowercase(array $array_sections)
    {
        $count = 0;
        $format = $this->format;
        $course = $format->get_course();
        foreach ($array_sections as $array_section) {

            if (empty($array_section->namesection) && !$course->section_zero_ubication) continue;
            $array_section->namesection = $this->convert_lowercase_letter($count, 'a');
            $count++;
        }

        return $array_sections;
    }

    /**
     * Return sections in uppercase
     *
     * @param array $array_sections
     * @return array
     */
    private function leter_uppercase(array $array_sections)
    {
        $count = 0;
        $format = $this->format;
        $course = $format->get_course();
        foreach ($array_sections as $array_section) {
            if (empty($array_section->namesection) && !$course->section_zero_ubication) continue;
            $array_section->namesection = $this->convert_uppercase_letter($count);
            $count++;
        }

        return $array_sections;
    }

    /**
     * Return sections in roman numbers
     *
     * @param array $array_sections
     * @return array
     */
    private function roman_numbers(array $array_sections)
    {
        $options = $this->get_numbers_in_roman();
        $count = 1;
        $format = $this->format;
        $course = $format->get_course();
        foreach ($array_sections as $array_section) {

            if (empty($array_section->namesection) && !$course->section_zero_ubication) continue;

            $array_section->namesection = $options[$count];
            $count++;
        }

        return $array_sections;
    }

    /**
     * Groping sections
     *
     * @param $array_sections
     * @param $course
     * @return mixed
     * @throws \dml_exception
     */
    public function agruping_sections($array_sections, $course)
    {
        $max_groups = get_config('format_buttons', 'max_groups');

        $atribute_sections = [];
        if ($max_groups != 0) {
            for ($i = 0; $i < $max_groups; $i++) {
                $group_section = "group_sections" . ($i + 1);
                if ($course->{$group_section} != 0) {
                    $obj = new stdClass();
                    $obj->count = $course->{$group_section};

                    $title = "group_title" . ($i + 1);
                    $obj->title = $course->{$title};

                    $color = "group_colorfont" . ($i + 1);
                    $obj->color = $course->{$color};

                    $atribute_sections[$i + 1] = $obj;
                }
            }
        }

        $total_count_group = 0;
        foreach ($atribute_sections as $atribute_section) {
            $num_sections = $atribute_section->count;
            $count = 0;
            $zero = 0;
            $count_first_btn_section = 0;
            if ($num_sections != 0) {
                foreach ($array_sections as $section) {
                    $zero++;
                    if ($zero == 1) continue;
                    if ($count == $num_sections + $total_count_group) break;
                    $count++;
                    if ($total_count_group >= $count) continue;
                    $count_first_btn_section++;
                    if ($atribute_section->color != "") {
                        $section->groupbg = $atribute_section->color;
                    }
                    $section->namesection = $num_sections == 1 ? "..." : $this->get_namesection_for_btn($count - $total_count_group, $course);
                    if ($atribute_section->title != "" && $count_first_btn_section == 1) {
                        $context = \context_course::instance($course->id);
                        $section->text_section = format_string($atribute_section->title, true, ['context' => $context]);
                    }
                }
                $total_count_group += $num_sections;
            }
        }
        return $array_sections;
    }

    /**
     * Convert leter in lowercase
     *
     * @param $num
     * @param $baseChar
     * @return string
     */
    private function convert_lowercase_letter($num, $baseChar)
    {
        $letters = '';

        do {
            $letters = chr(($num % 26) + ord($baseChar)) . $letters;
            $num = intval($num / 26) - 1;
        } while ($num >= 0);

        return $letters;
    }

    /**
     * Leter uppercase
     *
     * @param $num
     * @return string
     */
    private function convert_uppercase_letter($num)
    {
        $letters = '';

        do {
            $letters = chr($num % 26 + 65) . $letters;
            $num = intval($num / 26) - 1;
        } while ($num >= 0);

        return $letters;
    }

    /**
     * Get numbers in roman
     *
     * @return string[]
     */
    private function get_numbers_in_roman()
    {
        $romannumbers = array(
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X',
            20 => 'XX', 30 => 'XXX', 40 => 'XL', 50 => 'L', 60 => 'LX', 70 => 'LXX', 80 => 'LXXX', 90 => 'XC', 100 => 'C'
        );

        for ($i = 11; $i <= 19; $i++) {
            $romannumbers[$i] = 'X' . $romannumbers[$i % 10];
        }

        for ($i = 21; $i <= 99; $i++) {
            if ($i % 10 === 0) {
                $romannumbers[$i] = $romannumbers[$i - $i % 10];
            } else {
                $romannumbers[$i] = $romannumbers[$i - $i % 10] . $romannumbers[$i % 10];
            }
        }
        return $romannumbers;
    }

    /**
     * Return namesection for btn
     *
     * @param $count
     * @param $course
     * @return mixed|string
     */
    public function get_namesection_for_btn($count, $course)
    {
        $letters = '';
        switch ($course->selectoption) {
            case "number":
                //If number its default
                break;
            case 'leter_lowercase':
                $count--;
                do {
                    $letters = chr(($count % 26) + ord('a')) . $letters;
                    $count = intval($count / 26) - 1;
                } while ($count >= 0);
                $count = $letters;
                break;
            case 'leter_uppercase':
                $count--;
                do {
                    $letters = chr(($count % 26) + ord('A')) . $letters;
                    $count = intval($count / 26) - 1;
                } while ($count >= 0);

                $count = $letters;
                break;
            case 'roman_numbers':
                $count = $this->get_numbers_in_roman()[$count];
                break;
            default:
                //If not option, Its default
                break;
        }
        return $count;
    }

    /**
     * Return the image file
     *
     * @param string $filearea File area of the plugin setting.
     * @param string $file_name Value of the setting: the path of the file ("/name.png").
     * @return string Data URL of the image, or an empty string if the file does not exist.
     */
    public function get_content_file($filearea, $file_name)
    {
        // The setting (admin_setting_configstoredfile) saves the file in the system context with item id 0.
        $file = get_file_storage()->get_file(\context_system::instance()->id, 'format_buttons', $filearea, 0, '/',
            ltrim($file_name, '/'));

        if ($file) {
            $image_content = $file->get_content();

            $image_base64 = base64_encode($image_content);
            $mime_type = $file->get_mimetype();
            $image_src = 'data:' . $mime_type . ';base64,' . $image_base64;

            return $image_src;
        } else {
            return "";
        }
    }

    /**
     * Key of the last section opened by the user in the course.
     *
     * It stores the section id, not its number, so moving sections keeps the same section.
     *
     * @return string
     */
    private function last_section_key(): string
    {
        global $USER;
        return 'id_' . $USER->id . '_' . $this->format->get_course()->id;
    }

    /**
     * Saves the last section opened by the user in the course.
     *
     * @param int $sectionid Section id.
     * @return void
     */
    public function save_last_section_access($sectionid)
    {
        cache::make('format_buttons', 'user_last_section')->set($this->last_section_key(), (int) $sectionid);
    }

    /**
     * Returns the last section opened by the user in the course.
     *
     * @return int Section id, or 0 if there is none.
     * @throws \coding_exception
     */
    public function get_last_section_access()
    {
        return (int) cache::make('format_buttons', 'user_last_section')->get($this->last_section_key());
    }

}