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
 * Tooltips and click ripple of the section buttons.
 *
 * @module     format_buttons/local/effects
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Tooltip from 'theme_boost/bootstrap/tooltip';

/**
 * Sets up the buttons.
 *
 * @param {String} selector Buttons nav selector.
 */
export const init = (selector) => {
    const nav = document.querySelector(selector);
    if (!nav || nav.dataset.fbEffects) {
        return;
    }
    nav.dataset.fbEffects = 1;
    nav.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((button) => Tooltip.getOrCreateInstance(button));

    if (!nav.classList.contains('format-buttons-animated')) {
        return;
    }
    // Ripple from the click point (the animation is in CSS, and off with reduced motion).
    nav.addEventListener('pointerdown', (e) => {
        const button = e.target.closest('.format-buttons-btn');
        if (!button) {
            return;
        }
        const rect = button.getBoundingClientRect();
        button.style.setProperty('--fb-x', `${e.clientX - rect.left}px`);
        button.style.setProperty('--fb-y', `${e.clientY - rect.top}px`);
        button.classList.remove('is-rippling');
        // Restart the animation.
        void button.offsetWidth;
        button.classList.add('is-rippling');
    });
    nav.addEventListener('animationend', (e) => {
        if (e.animationName === 'format-buttons-ripple') {
            e.target.closest('.format-buttons-btn')?.classList.remove('is-rippling');
        }
    });
};
