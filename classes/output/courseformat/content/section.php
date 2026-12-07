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
 * Section of the Buttons course format.
 *
 * @package     format_buttons
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_buttons\output\courseformat\content;

use core_courseformat\output\local\content\section as section_base;
use format_buttons\local\colours;
use stdClass;

/**
 * Section of the Buttons format.
 *
 * The section header, the control menu and the activity items are format_buttons classes that core finds by
 * their namespace, so the control menu is only added in editing mode, as in the core formats.
 */
class section extends section_base
{
    /**
     * Template name
     *
     * @param renderer_base $renderer
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string
    {
        return 'format_buttons/local/content/section';
    }

    /**
     * Adds the colour of the section, when the course colours the sections (btn_sectiontheme).
     *
     * @param \renderer_base $output
     * @return stdClass
     */
    public function export_for_template(\renderer_base $output): stdClass {
        $data = parent::export_for_template($output);
        $colour = colours::normalise($this->section->btn_color ?? '');
        if ($colour && !empty($this->format->get_course()->btn_sectiontheme) && !$this->section->is_delegated()) {
            // Links need 4.5:1 on the light (white or grey cards) and the dark backgrounds.
            $text = colours::readable_on($colour, colours::LIGHT_BG);
            $dark = colours::readable_on($colour, colours::DARK_BG);
            $data->tintstyle = "--format-buttons-accent: {$colour}; --format-buttons-accent-rgb: " . colours::rgb_list($colour)
                . "; --format-buttons-accent-fg: " . colours::text_on($colour)
                . "; --format-buttons-accent-text: {$text}; --format-buttons-accent-text-rgb: " . colours::rgb_list($text)
                . "; --format-buttons-accent-dark: {$dark}; --format-buttons-accent-dark-rgb: " . colours::rgb_list($dark) . ';';
        }
        return $data;
    }
}