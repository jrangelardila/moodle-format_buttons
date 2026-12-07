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
 * Colour helpers: validation and contrast (WCAG 2.1).
 *
 * @package     format_buttons
 * @copyright   2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class colours {
    /** @var string Text colour on light backgrounds (Bootstrap body colour). */
    const DARK = '#1d2125';

    /** @var string Text colour on dark backgrounds. */
    const LIGHT = '#ffffff';

    /** @var string Light grey of cards; text readable on it is readable on white too. */
    const LIGHT_BG = '#f8f9fa';

    /** @var string Page background in dark mode. */
    const DARK_BG = '#212529';

    /**
     * A hex colour (#rgb or #rrggbb) as #rrggbb, or '' if it is not one.
     *
     * @param string|null $value
     * @return string
     */
    public static function normalise(?string $value): string {
        $value = strtolower(trim((string) $value));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m)) {
            return "#{$m[1]}{$m[1]}{$m[2]}{$m[2]}{$m[3]}{$m[3]}";
        }
        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : '';
    }

    /**
     * A colour typed in the legacy course settings, if it is a plain CSS colour (hex, name, rgb()/hsl()).
     *
     * It goes into a style attribute, so anything else is ignored.
     *
     * @param string|null $value
     * @return string The colour, or ''.
     */
    public static function css(?string $value): string {
        $value = trim((string) $value);
        if (preg_match('/^(#[0-9a-f]{3,8}|[a-z]{3,30}|(rgb|rgba|hsl|hsla)\([0-9.,%\s\/a-z]+\))$/i', $value)) {
            return $value;
        }
        return '';
    }

    /**
     * RGB components of a hex colour.
     *
     * @param string $hex Normalised colour.
     * @return int[]
     */
    public static function rgb(string $hex): array {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /**
     * Relative luminance.
     *
     * @param string $hex Normalised colour.
     * @return float
     */
    public static function luminance(string $hex): float {
        $c = array_map(function ($v) {
            $v /= 255;
            return $v <= 0.04045 ? $v / 12.92 : ((($v + 0.055) / 1.055) ** 2.4);
        }, self::rgb($hex));
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /**
     * Contrast ratio between two colours (1 to 21).
     *
     * @param string $a Normalised colour.
     * @param string $b Normalised colour.
     * @return float
     */
    public static function contrast(string $a, string $b): float {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Text colour (light or dark) with the best contrast on a background.
     *
     * @param string $bg Normalised colour.
     * @return string
     */
    public static function text_on(string $bg): string {
        return self::contrast($bg, self::LIGHT) >= self::contrast($bg, self::DARK) ? self::LIGHT : self::DARK;
    }

    /**
     * Mix of two colours.
     *
     * @param string $a Normalised colour.
     * @param string $b Normalised colour.
     * @param float $weight Amount of $b, 0 to 1.
     * @return string
     */
    public static function mix(string $a, string $b, float $weight): string {
        $ca = self::rgb($a);
        $cb = self::rgb($b);
        $out = '#';
        for ($i = 0; $i < 3; $i++) {
            $out .= sprintf('%02x', (int) round($ca[$i] + ($cb[$i] - $ca[$i]) * $weight));
        }
        return $out;
    }

    /**
     * The colour, darkened or lightened just enough to be readable as text on a background (4.5:1).
     *
     * @param string $colour Normalised colour.
     * @param string $bg Normalised background.
     * @return string
     */
    public static function readable_on(string $colour, string $bg): string {
        $towards = self::luminance($bg) > 0.5 ? '#000000' : '#ffffff';
        for ($w = 0; $w <= 1; $w += 0.05) {
            $candidate = self::mix($colour, $towards, $w);
            if (self::contrast($candidate, $bg) >= 4.5) {
                return $candidate;
            }
        }
        return $towards;
    }

    /**
     * "r, g, b" of a colour, for the --bs-*-rgb properties.
     *
     * @param string $hex Normalised colour.
     * @return string
     */
    public static function rgb_list(string $hex): string {
        return implode(', ', self::rgb($hex));
    }
}
