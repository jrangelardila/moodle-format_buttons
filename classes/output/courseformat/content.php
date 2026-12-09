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
     * @var stdClass[] Buttons of the sections, in course order (section 0 included).
     */
    private $array_sections;
    /**
     * @var string Shape of the buttons: rounded or square.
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

    /** @var self[] Content of the courses built in this request, for the section headers. */
    private static array $instances = [];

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

        // Any value other than rounded gives square buttons.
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
        self::$instances[self::instance_key($format)] = $this;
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
     * Template of the course content.
     *
     * @param \renderer_base $renderer
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string
    {
        return 'format_buttons/local/content';
    }

    /**
     * Exports the buttons, the displayed section and the section navigation.
     *
     * @param \renderer_base $output
     * @return object
     * @throws \moodle_exception
     */
    public function export_for_template(\renderer_base $output)
    {
        global $PAGE;
        $format = $this->format;
        if ($format->show_editor()) {
            // Highlight and unhighlight from the section menu without reloading, as in the Topics format.
            $PAGE->requires->js_call_amd('format_topics/mutations', 'init');
            $PAGE->requires->js_call_amd('format_topics/section', 'init');
        }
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
            'title' => $format->page_title(),
            'initialsection' => $this->get_initialsection($output),
            'sections' => $exportsection ? [$exportsection] : [],
            'format' => $format->get_format(),
            'groups' => $this->export_groups(),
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
        if ($this->hasaddsection) {
            $addsection = new $this->addsectionclass($format);
            $data->numsections = $addsection->export_for_template($output);
        }

        if ($format->show_editor()) {
            $bulkedittools = new $this->bulkedittoolsclass($format);
            $data->bulkedittools = $bulkedittools->export_for_template($output);
        }
        // Image shown above the buttons (plugin setting image_sections).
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
            if (!empty($course->title_section_view)) {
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
     * The section displayed below the buttons, instead of the list of sections of core.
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
     * Section 0, when it is displayed above the buttons.
     *
     * @param \renderer_base $output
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
     * Builds the buttons of the sections: numbering, groups, colours and labels.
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
            // Button of the displayed section.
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
                // Numbers: the section number is already set.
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
     * The buttons split in their groups, in order. Buttons outside a group make a group without title.
     *
     * @return array
     */
    private function export_groups(): array {
        $groups = [];
        $current = null;
        foreach ($this->array_sections as $info) {
            if (empty($info->body)) {
                continue;
            }
            $key = $info->groupindex ?? 0;
            if (!$current || $current->key !== $key) {
                $current = (object) ['key' => $key, 'buttons' => [], 'grouped' => $key !== 0];
                $groups[] = $current;
            }
            if (!empty($info->text_section)) {
                // Named so the template does not take the page title for untitled groups.
                $current->grouptitle = $info->text_section;
            }
            $current->buttons[] = $info;
        }
        return $groups;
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
     * The content of a course, built once per request (the section headers need its buttons).
     *
     * @param course_format $format
     * @return self
     */
    public static function instance(course_format $format): self {
        return self::$instances[self::instance_key($format)] ?? new static($format);
    }

    /**
     * Key of the content of a course in this request: the course and the revision of its cache.
     *
     * @param course_format $format
     * @return string
     */
    private static function instance_key(course_format $format): string {
        return $format->get_courseid() . ':' . ($format->get_course()->cacherev ?? 0);
    }

    /**
     * Header of a section with a button: its button, position and progress, to show around the section title.
     *
     * @param \section_info $section
     * @return stdClass|null Null when the section has no button.
     */
    public function export_hero(\section_info $section): ?stdClass {
        global $USER;
        $buttons = array_values(array_filter($this->array_sections, fn($info) => !empty($info->body)));
        $button = $this->find_button((int) $section->sectionnum);
        if (!$button) {
            return null;
        }
        $modinfo = $this->format->get_modinfo();
        $index = array_search($button, $buttons, true) + 1;
        $header = (object) [
            'button' => $button,
            'position' => get_string('sectionof', 'format_buttons', (object) ['index' => $index, 'total' => count($buttons)]),
            'mark' => str_pad((string) $index, 2, '0', STR_PAD_LEFT),
        ];
        // Activities the user can open (labels and other inline content have no page).
        $cms = array_map(fn($cmid) => $modinfo->get_cm($cmid), $modinfo->get_sections()[$section->sectionnum] ?? []);
        $cms = array_filter($cms, fn($cm) => $cm->uservisible && $cm->has_view());
        if ($cms) {
            $header->activities = get_string('sectionactivities', 'format_buttons', count($cms));
        }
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
                unset($header->activities);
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
     * Numbers the buttons with lowercase letters (a, b, ..., z, aa).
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
     * Numbers the buttons with uppercase letters (A, B, ..., Z, AA).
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
     * Numbers the buttons with roman numerals (I to C).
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
     * Assigns the buttons to the groups of the course settings, in order after section 0.
     *
     * Each group sets the group index, colour and title (on its first button) and numbers its buttons.
     *
     * @param stdClass[] $array_sections Buttons of the sections.
     * @param stdClass $course Course with its format options.
     * @return stdClass[]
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

                    // Restart the numbering at the group (default) or continue that of the group before.
                    $obj->restart = (bool) ($course->{'group_restart' . ($i + 1)} ?? true);

                    $atribute_sections[$i + 1] = $obj;
                }
            }
        }

        $total_count_group = 0;
        $number = 0;
        foreach ($atribute_sections as $groupindex => $atribute_section) {
            if ($atribute_section->restart) {
                $number = 0;
            }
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
                    $section->groupindex = $groupindex;
                    if ($atribute_section->color != "") {
                        $section->groupbg = $atribute_section->color;
                    }
                    $number++;
                    if ($num_sections == 1 && $atribute_section->restart) {
                        $section->namesection = '...';
                    } else {
                        $section->namesection = $this->get_namesection_for_btn($number, $course);
                    }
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
     * Letters for a zero-based position: 0 is the base letter, 26 is two letters.
     *
     * @param int $num Zero-based position.
     * @param string $baseChar First letter ('a' or 'A').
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
     * Uppercase letters for a zero-based position: 0 is A, 26 is AA.
     *
     * @param int $num Zero-based position.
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
     * Roman numerals from 1 to 100, indexed by their value.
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
     * Label of the button at a position, in the numbering style of the course.
     *
     * @param int $count One-based position.
     * @param stdClass $course Course with its format options.
     * @return int|string
     */
    public function get_namesection_for_btn($count, $course)
    {
        $letters = '';
        switch ($course->selectoption) {
            case "number":
                // Numbers: the position itself.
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
                // Unknown style: numbers.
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