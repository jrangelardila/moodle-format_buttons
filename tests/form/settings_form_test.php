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

/**
 * Tests of the "Customise buttons" form.
 *
 * @package     format_buttons
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_buttons\form\settings_form::class)]
final class settings_form_test extends \advanced_testcase {
    /**
     * Submitted data of the form, with the current values.
     *
     * @param \stdClass $course
     * @return array
     */
    protected function form_data(\stdClass $course): array {
        $data = ['courseid' => $course->id] + course_get_format($course)->get_format_options();
        foreach (get_fast_modinfo($course)->get_section_info_all() as $section) {
            foreach (['label', 'icon', 'color', 'selcolor'] as $field) {
                $data["s{$section->id}_{$field}"] = '';
            }
        }
        return $data;
    }

    /**
     * Saving the form stores the course and section options.
     */
    public function test_submission(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 2]);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $data = $this->form_data($course);
        $data['btn_labelmode'] = 'name';
        $data["s{$section->id}_icon"] = 'fa-solid fa-flask';
        $data["s{$section->id}_color"] = '#198754';

        $form = new settings_form(null, null, 'post', '', [], true, settings_form::mock_ajax_submit($data));
        $form->set_data_for_dynamic_submission();
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();

        $this->assertSame('name', course_get_format($course->id)->get_format_options()['btn_labelmode']);
        $options = course_get_format($course->id)->get_format_options($section);
        $this->assertSame('fa-solid fa-flask', $options['btn_icon']);
        $this->assertSame('#198754', $options['btn_color']);
    }

    /**
     * Invalid icons and colours are rejected.
     */
    public function test_validation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 2]);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $data = $this->form_data($course);
        $data["s{$section->id}_icon"] = 'fa-solid fa-nope';
        $data['bgcolor'] = 'url(x)';

        $form = new settings_form(null, null, 'post', '', [], true, settings_form::mock_ajax_submit($data));
        $form->set_data_for_dynamic_submission();
        $this->assertFalse($form->is_validated());
    }

    /**
     * Students cannot use the form.
     */
    public function test_access(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 2]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $form = new settings_form(null, null, 'post', '', [], true, ['courseid' => $course->id]);
        $this->expectException(\required_capability_exception::class);
        $form->set_data_for_dynamic_submission();
        (fn() => $this->check_access_for_dynamic_submission())->call($form);
    }

    /**
     * The form rendered by the web service carries its JS (tabs, pickers).
     */
    public function test_render_includes_js(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'buttons', 'numsections' => 2]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $result = \core_form\external\dynamic_form::execute(settings_form::class, 'courseid=' . $course->id);
        $this->assertFalse($result['submitted']);
        $this->assertStringContainsString('format_buttons/local/settingsform', $result['javascript']);
        $this->assertStringContainsString('id_tab_sections', $result['html']);
    }
}
