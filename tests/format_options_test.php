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

namespace format_buttons;

/**
 * Tests of the format options added in 2.0.
 *
 * @package     format_buttons
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_buttons::class)]
final class format_options_test extends \advanced_testcase {
    /**
     * New courses get the 2.0 defaults.
     */
    public function test_defaults(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 3]);
        $options = course_get_format($course)->get_format_options();
        $this->assertSame('subtle', $options['btn_animation']);
        $this->assertSame('number', $options['btn_labelmode']);
        $this->assertEquals(1, $options['btn_sectiontheme']);
    }

    /**
     * Section options are validated before they are stored.
     */
    public function test_section_options(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 3]);
        $format = course_get_format($course);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $format->update_section_format_options(['id' => $section->id, 'btn_color' => '#ABC', 'btn_icon' => 'bi bi-book',
            'btn_label' => 'Intro']);
        $format->update_section_format_options([
            'id' => $section->id,
            'btn_selcolor' => 'url(x)',
            'btn_icon' => 'fa-solid fa-nope',
        ]);
        $options = course_get_format($course)->get_format_options($section);
        $this->assertSame('#aabbcc', $options['btn_color']);
        $this->assertSame('bi bi-book', $options['btn_icon']);
        $this->assertSame('', $options['btn_selcolor']);
        $this->assertSame('Intro', get_fast_modinfo($course)->get_section_info(1)->btn_label);
    }

    /**
     * Users without format/buttons:customise cannot change the 2.0 options.
     */
    public function test_capability(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 3]);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'teacher');
        $editing = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $section = get_fast_modinfo($course)->get_section_info(1);

        $this->setUser($teacher);
        $this->assertFalse(course_get_format($course)->can_customise());
        course_get_format($course)->update_section_format_options(['id' => $section->id, 'btn_color' => '#ff0000']);
        $this->assertSame('', course_get_format($course)->get_format_options($section)['btn_color']);

        $this->setUser($editing);
        $this->assertTrue(course_get_format($course)->can_customise());
        course_get_format($course)->update_section_format_options(['id' => $section->id, 'btn_color' => '#ff0000']);
        $this->assertSame('#ff0000', course_get_format($course)->get_format_options($section)['btn_color']);

        // A course override gives the capability to another role.
        role_change_permission(
            $GLOBALS['DB']->get_field('role', 'id', ['shortname' => 'teacher']),
            \context_course::instance($course->id),
            'format/buttons:customise',
            CAP_ALLOW
        );
        $this->setUser($teacher);
        $this->assertTrue(course_get_format($course)->can_customise());
    }

    /**
     * The buttons export the icon, colours and label of their section.
     */
    public function test_export(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 3]);
        $format = course_get_format($course);
        $format->update_course_format_options(['btn_iconnumber' => 1]);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $format->update_section_format_options(['id' => $section->id, 'btn_color' => '#198754', 'btn_icon' => 'bi bi-book']);
        rebuild_course_cache($course->id, true);

        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $format = course_get_format($course->id);
        $output = new \format_buttons\output\courseformat\content($format);
        $data = $output->export_for_template($PAGE->get_renderer('format_buttons'));
        $button = $data->groups[0]->buttons[0];
        $this->assertSame('fbbi fbbi-book', $button->icon);
        $this->assertSame('#198754', $button->bg);
        $this->assertSame('1', (string) $button->badge);
        $this->assertNotEmpty($data->bootstrapcss);
        $this->assertSame('subtle', $data->animation);
        // The displayed section has the header with its button and position.
        $hero = $data->sections[0]->header->hero;
        $this->assertSame('fbbi fbbi-book', $hero->button->icon);
        $this->assertSame(get_string('sectionof', 'format_buttons', (object) ['index' => 1, 'total' => 3]), $hero->position);
    }

    /**
     * Groups keep their buttons together, with their title; the buttons after the groups go in a group without title.
     */
    public function test_groups(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('max_groups', 3, 'format_buttons');
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 6]);
        course_get_format($course)->update_course_format_options(['group_sections1' => 2, 'group_title1' => 'First',
            'group_sections2' => 3, 'group_title2' => 'Second']);

        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $output = new \format_buttons\output\courseformat\content(course_get_format($course->id));
        $groups = $output->export_for_template($PAGE->get_renderer('format_buttons'))->groups;
        $this->assertCount(3, $groups);
        $this->assertSame(['First', 'Second', null], array_map(fn($g) => $g->grouptitle ?? null, $groups));
        $this->assertSame([2, 3, 1], array_map(fn($g) => count($g->buttons), $groups));
        $this->assertSame([true, true, false], array_map(fn($g) => $g->grouped, $groups));
    }

    /**
     * Each group restarts the numbering, unless set to continue that of the group before.
     */
    public function test_group_numbering(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('max_groups', 3, 'format_buttons');
        $PAGE->set_url('/');
        $names = function (array $options) use ($PAGE): array {
            $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 7]);
            course_get_format($course)->update_course_format_options(
                ['group_sections1' => 3, 'group_sections2' => 2, 'group_sections3' => 1] + $options);
            $output = new \format_buttons\output\courseformat\content(course_get_format($course->id));
            $groups = $output->export_for_template($PAGE->get_renderer('format_buttons'))->groups;
            return array_map(fn($g) => array_map(fn($b) => (string) $b->namesection, $g->buttons), $groups);
        };
        // Default: every group from 1; a group of one section shows "...".
        $this->assertSame([['1', '2', '3'], ['1', '2'], ['...'], ['7']], $names([]));
        // Continue: the groups go on from the one before; a restart in between starts again.
        $this->assertSame([['1', '2', '3'], ['4', '5'], ['6'], ['7']],
            $names(['group_restart2' => 0, 'group_restart3' => 0]));
        $this->assertSame([['1', '2', '3'], ['1', '2'], ['3'], ['7']], $names(['group_restart3' => 0]));
        // Other numbering styles follow the same count.
        $this->assertSame([['I', 'II', 'III'], ['IV', 'V'], ['...'], ['VII']],
            $names(['group_restart2' => 0, 'selectoption' => 'roman_numbers']));
    }

    /**
     * Backup and restore keep the course and section options.
     */
    public function test_backup_restore(): void {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 2]);
        course_get_format($course)->update_course_format_options(['btn_animation' => 'lively']);
        $section = get_fast_modinfo($course)->get_section_info(2);
        course_get_format($course)->update_section_format_options(['id' => $section->id, 'btn_icon' => 'fa-solid fa-flask']);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $newid = \restore_dbops::create_new_course('Restored', 'restored', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $this->assertSame('lively', course_get_format($newid)->get_format_options()['btn_animation']);
        $restored = get_fast_modinfo($newid)->get_section_info(2);
        $this->assertSame('fa-solid fa-flask', course_get_format($newid)->get_format_options($restored)['btn_icon']);
    }
}
