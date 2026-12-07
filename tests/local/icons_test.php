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

namespace format_buttons\local;

/**
 * Tests of the icon catalogue.
 *
 * @package     format_buttons
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_buttons\local\icons::class)]
final class icons_test extends \advanced_testcase {
    /**
     * Icons of both libraries are valid; unknown or malformed names are not.
     */
    public function test_is_valid(): void {
        $this->resetAfterTest();
        foreach (['fa-solid fa-book', 'fa-regular fa-star', 'fa-brands fa-github', 'bi bi-book'] as $icon) {
            $this->assertTrue(icons::is_valid($icon), $icon);
        }
        foreach (['fa-solid fa-nope', 'fa fa-book', 'bi bi-book" onclick="x', 'fa-light fa-book', ''] as $icon) {
            $this->assertFalse(icons::is_valid($icon), $icon);
        }
    }

    /**
     * The catalogue has both libraries, every icon in a category, and CSS for every Bootstrap icon.
     */
    public function test_catalogue(): void {
        global $CFG;
        $catalogue = json_decode(file_get_contents($CFG->dirroot . icons::CATALOGUE), true);
        $this->assertGreaterThan(4000, count($catalogue['icons']));
        $this->assertEmpty(array_filter($catalogue['icons'], fn($icon) => empty($icon[1])));
        $css = file_get_contents($CFG->dirroot . icons::BOOTSTRAP_CSS);
        foreach (array_keys($catalogue['icons']) as $name) {
            if (icons::is_bootstrap($name)) {
                $this->assertStringContainsString('.fbbi-' . substr($name, 6) . '::before', $css);
            }
        }
    }

    /**
     * Bootstrap Icons use the plugin's own classes.
     */
    public function test_css_classes(): void {
        $this->assertSame('fbbi fbbi-book', icons::css_classes('bi bi-book'));
        $this->assertSame('fa-solid fa-book', icons::css_classes('fa-solid fa-book'));
    }
}
