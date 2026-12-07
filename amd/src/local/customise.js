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
 * Opens the "Customise buttons" modal from the course page.
 *
 * @module     format_buttons/local/customise
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalForm from 'core_form/modalform';
import {getString} from 'core/str';

/**
 * Opens the form.
 *
 * @param {Number} courseid
 * @param {HTMLElement|null} returnFocus
 */
const open = (courseid, returnFocus = null) => {
    const form = new ModalForm({
        formClass: 'format_buttons\\form\\settings_form',
        args: {courseid},
        modalConfig: {title: getString('customise', 'format_buttons')},
        saveButtonText: getString('savechanges'),
        returnFocus,
    });
    form.addEventListener(form.events.FORM_SUBMITTED, () => window.location.reload());
    form.show();
};

/**
 * Listens to the "Customise buttons" links.
 *
 * @param {Number} courseid
 * @param {Boolean} autoopen Open the form now (the link of the course menu adds fbcustomise=1 to the URL).
 */
export const init = (courseid, autoopen) => {
    document.addEventListener('click', (e) => {
        const link = e.target.closest('[data-action="format-buttons-customise"]');
        if (link) {
            e.preventDefault();
            open(courseid, link);
        }
    });
    if (autoopen) {
        // Remove the parameter, so reloading the page does not open the form again.
        const url = new URL(window.location.href);
        url.searchParams.delete('fbcustomise');
        window.history.replaceState(null, '', url);
        open(courseid);
    }
};
