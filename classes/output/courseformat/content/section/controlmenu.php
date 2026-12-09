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
 * Control menu of a section in the Buttons course format.
 *
 * @package     format_buttons
 * @copyright   2023 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_buttons\output\courseformat\content\section;

use core\exception\moodle_exception;
use core\output\action_menu\link;
use core\output\action_menu\link_secondary;
use core\output\pix_icon;
use core\url;
use format_topics\output\courseformat\content\section\controlmenu as controlmenu_format_topics;

/**
 * Control menu of a section in the Buttons course format.
 */
class controlmenu extends controlmenu_format_topics
{
    /**
     * Template of the section menu.
     *
     * @param \renderer_base $renderer
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string
    {
        return 'format_buttons/local/content/section/controlmenu';
    }

    /**
     * Items of the section menu: those of core plus Highlight.
     *
     * @return array
     * @throws \coding_exception
     * @throws moodle_exception
     */
    public function section_control_items()
    {
        $controls = [];

        $controls['view'] = $this->get_section_view_item();

        if (!$this->section->is_orphan()) {
            $controls['edit'] = $this->get_section_edit_item();
            // Highlight, as in the Topics format: the highlighted section gets a frame in its colour.
            if ($this->section->sectionnum && has_capability('moodle/course:setcurrentsection', $this->coursecontext)) {
                $controls['highlight'] = $this->get_section_highlight_item();
            }
            $controls['duplicate'] = $this->get_section_duplicate_item();
            $controls['visibility'] = $this->get_section_visibility_item();
            $controls['movesection'] = $this->get_section_movesection_item();
            $controls['permalink'] = $this->get_section_permalink_item();
        }

        $controls['delete'] = $this->get_section_delete_item();

        return $controls;
    }

    /**
     * Link to the section page, except on that page.
     *
     * @return link|null
     * @throws moodle_exception
     * @throws \coding_exception
     */
    protected function get_section_view_item(): ?link {
        // Only show the view link if we are not already in the section view page.
        if ($this->format->get_sectionid() == $this->section->id) {
            return null;
        }
        return new link_secondary(
            url: new url('/course/section.php', ['id' => $this->section->id]),
            icon: new pix_icon('i/viewsection', ''),
            text: get_string('view'),
            attributes: ['class' => 'view'],
        );
    }
}