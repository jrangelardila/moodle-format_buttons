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
 * Header of a section in the Buttons course format.
 *
 * @package     format_buttons
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_buttons\output\courseformat\content\section;

use core_courseformat\base as course_format;
use core_courseformat\output\local\content\section\header as class_header;
use section_info;
use stdClass;

/**
 * Header of a section in the Buttons course format.
 */
class header extends class_header
{
    /**
     * Config to the sectioname
     *
     * @var bool
     */
    var bool $sectioname_return = true;

    /**
     * Constructor
     *
     * @param course_format $format
     * @param section_info $section
     */
    public function __construct(course_format $format, section_info $section)
    {
        parent::__construct($format, $section);
        if ($this->format->get_course()->title_section_view == 0) {
            $this->sectioname_return = false;
        }
    }

    /**
     * export data for the template
     *
     * @param \renderer_base $output
     * @return stdClass
     */
    public function export_for_template(\renderer_base $output): stdClass
    {
        $data = parent::export_for_template($output);
        // The course can hide the section titles (the buttons already name the sections). They are only hidden
        // visually, so screen readers still announce them, and not in editing mode, where they are edited in place.
        if (!$this->sectioname_return && !$this->format->show_editor()) {
            $data->hidetitle = true;
        }
        // The section header above the buttons already shows the name of the displayed section.
        $course = $this->format->get_course();
        $section = $this->section;
        $hasbutton = !$section->is_delegated() && ($section->sectionnum != 0 || !empty($course->section_zero_ubication));
        if (!empty($course->btn_sectionheader) && !$this->format->show_editor() && $hasbutton) {
            $data->hidetitle = true;
        }

        return $data;
    }

    /**
     * template name
     *
     * @param \renderer_base $renderer
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string
    {
        return 'format_buttons/local/content/section/header';
    }

}