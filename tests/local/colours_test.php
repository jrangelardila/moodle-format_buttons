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
 * Tests of the colour helpers.
 *
 * @package     format_buttons
 * @category    test
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_buttons\local\colours::class)]
final class colours_test extends \basic_testcase {
    /**
     * Hex colours are normalised, anything else is rejected.
     *
     * @param string $value
     * @param string $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('normalise_provider')]
    public function test_normalise(string $value, string $expected): void {
        $this->assertSame($expected, colours::normalise($value));
    }

    /**
     * Values for test_normalise().
     *
     * @return array
     */
    public static function normalise_provider(): array {
        return [
            ['#ABC', '#aabbcc'],
            [' #0F6CBF ', '#0f6cbf'],
            ['red', ''],
            ['#12345', ''],
            ['#0f6cbf;background:url(x)', ''],
            ['', ''],
        ];
    }

    /**
     * Legacy colours accept plain CSS colours only.
     */
    public function test_css(): void {
        $this->assertSame('red', colours::css('red'));
        $this->assertSame('rgb(1, 2, 3)', colours::css('rgb(1, 2, 3)'));
        $this->assertSame('', colours::css('red;color:blue'));
        $this->assertSame('', colours::css('url(x)'));
        $this->assertSame('', colours::css('"><script>'));
    }

    /**
     * Contrast and readable colours (WCAG 4.5:1).
     */
    public function test_contrast(): void {
        $this->assertEqualsWithDelta(21, colours::contrast('#000000', '#ffffff'), 0.01);
        $this->assertSame('#ffffff', colours::text_on('#4d2433'));
        $this->assertSame(colours::DARK, colours::text_on('#ffe066'));
        foreach (['#ffe066', '#00ff00', '#0f6cbf', '#ffffff', '#000000'] as $colour) {
            $this->assertGreaterThanOrEqual(4.5, colours::contrast(colours::readable_on($colour, '#ffffff'), '#ffffff'));
            $grey = colours::readable_on($colour, colours::LIGHT_BG);
            $this->assertGreaterThanOrEqual(4.5, colours::contrast($grey, '#f8f9fa'));
            $this->assertGreaterThanOrEqual(4.5, colours::contrast($grey, '#ffffff'));
            $dark = colours::readable_on($colour, colours::DARK_BG);
            $this->assertGreaterThanOrEqual(4.5, colours::contrast($dark, colours::DARK_BG));
        }
        $this->assertSame('#808080', colours::mix('#000000', '#ffffff', 0.5));
        $this->assertSame('15, 108, 191', colours::rgb_list('#0f6cbf'));
    }
}
