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
     * Template of the section.
     *
     * @param renderer_base $renderer
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string
    {
        return 'format_buttons/local/content/section';
    }

    /**
     * Adds the colours of the section, its header (title_section_view) and its animation.
     *
     * @param \renderer_base $output
     * @return stdClass
     */
    public function export_for_template(\renderer_base $output): stdClass {
        $data = parent::export_for_template($output);
        if ($this->section->is_delegated()) {
            return $data;
        }
        $course = $this->format->get_course();
        $own = colours::normalise($this->section->btn_color ?? '');

        // Tint of the content (links, buttons) with the colour of the section.
        if ($own && !empty($course->btn_sectiontheme)) {
            // Links need 4.5:1 on the light (white or grey cards) and the dark backgrounds.
            $text = colours::readable_on($own, colours::LIGHT_BG);
            $dark = colours::readable_on($own, colours::DARK_BG);
            $data->tinted = true;
            $data->tintstyle = "--format-buttons-accent-text: {$text};"
                . ' --format-buttons-accent-text-rgb: ' . colours::rgb_list($text) . ';'
                . " --format-buttons-accent-dark: {$dark};"
                . ' --format-buttons-accent-dark-rgb: ' . colours::rgb_list($dark) . ';';
        }

        // Accent of the header and of the highlighted frame: the section colour, else the colour of the buttons.
        $accent = $own ?: colours::normalise($course->bgcolor ?? '');
        if ($accent) {
            $data->accentstyle = "--format-buttons-accent: {$accent}; --format-buttons-accent-rgb: " . colours::rgb_list($accent)
                . '; --format-buttons-accent-fg: ' . colours::text_on($accent) . ';';
        }

        // Header with the button, position and progress, when the titles are shown (always in editing mode).
        if (!empty($data->header) && (!empty($course->title_section_view) || $this->format->show_editor())) {
            $hero = \format_buttons\output\courseformat\content::instance($this->format)->export_hero($this->section);
            if ($hero) {
                $data->header->hero = $hero;
                $data->hashero = true;
            }
        }

        // Entrance of the activities, as set for the buttons (CSS, off with reduced motion and in editing mode).
        if (in_array($course->btn_animation ?? 'none', ['subtle', 'lively']) && !$this->format->show_editor()) {
            $data->revealanimation = $course->btn_animation;
        }
        return $data;
    }
}