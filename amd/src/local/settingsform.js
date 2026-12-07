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
 * Enhances the forms with button options: tabs, colour pickers, icon pickers and a live preview.
 *
 * Used by the "Customise buttons" modal and by the course and section edit forms.
 *
 * @module     format_buttons/local/settingsform
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {pickIcon, iconClasses, loadBootstrapIcons} from 'format_buttons/local/iconpicker';
import {getString} from 'core/str';

const HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;

/**
 * #rrggbb of a #rgb or #rrggbb colour.
 *
 * @param {String} value
 * @returns {String|null}
 */
const hex6 = (value) => {
    value = (value || '').trim();
    if (!HEX.test(value)) {
        return null;
    }
    return value.length === 4 ? '#' + [...value.slice(1)].map((c) => c + c).join('') : value.toLowerCase();
};

/**
 * Relative luminance of a #rrggbb colour.
 *
 * @param {String} hex
 * @returns {Number}
 */
const luminance = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => {
        const v = parseInt(hex.slice(i, i + 2), 16) / 255;
        return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

/**
 * Light or dark text, whichever contrasts more with the background (same rule as colours::text_on()).
 *
 * @param {String} hex
 * @returns {String}
 */
const textOn = (hex) => {
    const l = luminance(hex);
    const white = 1.05 / (l + 0.05);
    const dark = (l + 0.05) / (luminance('#1d2125') + 0.05);
    return white >= dark ? '#ffffff' : '#1d2125';
};

/**
 * Turns the header fieldsets of the form into tabs.
 *
 * @param {HTMLFormElement} form
 */
const makeTabs = (form) => {
    const fieldsets = [...form.querySelectorAll('fieldset[id^="id_tab_"]')];
    if (fieldsets.length < 2 || form.querySelector('.format-buttons-tabs')) {
        return;
    }
    const tabs = document.createElement('ul');
    tabs.className = 'nav nav-tabs format-buttons-tabs mb-3';
    tabs.setAttribute('role', 'tablist');
    const show = (index) => {
        fieldsets.forEach((fieldset, i) => {
            fieldset.hidden = i !== index;
            const link = tabs.children[i].firstChild;
            link.classList.toggle('active', i === index);
            link.setAttribute('aria-selected', i === index ? 'true' : 'false');
            link.tabIndex = i === index ? 0 : -1;
        });
    };
    fieldsets.forEach((fieldset, i) => {
        // The tab replaces the collapsible legend: the content is always expanded.
        const legend = fieldset.querySelector('legend');
        const title = legend?.textContent.trim() ?? '';
        if (legend) {
            legend.classList.add('visually-hidden');
        }
        fieldset.querySelectorAll('.collapse').forEach((c) => c.classList.add('show'));
        fieldset.classList.remove('collapsed');
        fieldset.setAttribute('role', 'tabpanel');
        const item = document.createElement('li');
        item.className = 'nav-item';
        item.setAttribute('role', 'presentation');
        const link = document.createElement('button');
        link.type = 'button';
        link.className = 'nav-link';
        link.id = fieldset.id + '_tab';
        link.setAttribute('role', 'tab');
        link.setAttribute('aria-controls', fieldset.id);
        link.textContent = title;
        link.addEventListener('click', () => show(i));
        link.addEventListener('keydown', (e) => {
            const move = {ArrowRight: 1, ArrowLeft: -1}[e.key];
            if (move) {
                const next = (i + move + fieldsets.length) % fieldsets.length;
                show(next);
                tabs.children[next].firstChild.focus();
            }
        });
        fieldset.setAttribute('aria-labelledby', link.id);
        item.appendChild(link);
        tabs.appendChild(item);
    });
    fieldsets[0].before(tabs);
    // After a failed validation, open the first tab with an error.
    const error = fieldsets.findIndex((f) => f.querySelector('.is-invalid, .form-control-feedback:not(:empty)'));
    show(Math.max(0, error));
};

/**
 * Adds a native colour picker next to a colour text field (they stay in sync).
 *
 * @param {HTMLInputElement} input
 * @param {String} label
 */
const addColourPicker = (input, label) => {
    if (input.dataset.fbEnhanced) {
        return;
    }
    input.dataset.fbEnhanced = 1;
    const picker = document.createElement('input');
    picker.type = 'color';
    picker.className = 'form-control form-control-color format-buttons-colourpicker';
    picker.setAttribute('aria-label', label + ': ' + (input.getAttribute('aria-label') || input.placeholder || input.name));
    const sync = () => {
        const hex = hex6(input.value);
        picker.value = hex ?? '#000000';
        picker.classList.toggle('is-empty', !hex);
    };
    picker.addEventListener('input', () => {
        input.value = picker.value;
        input.dispatchEvent(new Event('input', {bubbles: true}));
        input.dispatchEvent(new Event('change', {bubbles: true}));
        picker.classList.remove('is-empty');
    });
    input.addEventListener('input', sync);
    input.before(picker);
    sync();
};

/**
 * Adds a preview and a "Choose" button to an icon text field.
 *
 * @param {HTMLInputElement} input
 * @param {String} choose Text of the button.
 */
const addIconPicker = (input, choose) => {
    if (input.dataset.fbEnhanced) {
        return;
    }
    input.dataset.fbEnhanced = 1;
    const preview = document.createElement('span');
    preview.className = 'format-buttons-iconpreview';
    preview.setAttribute('aria-hidden', 'true');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-secondary btn-sm';
    button.textContent = choose;
    button.dataset.fbPick = 1;
    const sync = () => {
        const value = input.value.trim();
        preview.innerHTML = value ? `<i class="${iconClasses(value)}"></i>` : '';
    };
    button.addEventListener('click', async() => {
        const icon = await pickIcon({current: input.value.trim()});
        if (icon !== null) {
            input.value = icon;
            input.dispatchEvent(new Event('input', {bubbles: true}));
            input.dispatchEvent(new Event('change', {bubbles: true}));
        }
        button.focus();
    });
    input.addEventListener('input', sync);
    input.before(preview);
    input.after(button);
    sync();
};

/**
 * Live preview of the buttons in the "Customise buttons" form: a copy of the buttons of the page, updated with
 * the values of the form.
 *
 * @param {HTMLFormElement} form
 * @param {String} title
 */
const addPreview = (form, title) => {
    const nav = document.querySelector('.format-buttons-nav');
    if (!nav || form.querySelector('.format-buttons-preview')) {
        return;
    }
    const wrapper = document.createElement('div');
    wrapper.className = 'format-buttons-preview border rounded p-2 mb-3';
    wrapper.innerHTML = `<div class="small text-muted">${title}</div>`;
    const copy = nav.cloneNode(true);
    copy.removeAttribute('aria-label');
    copy.setAttribute('aria-hidden', 'true');
    copy.querySelector('[data-action="format-buttons-customise"]')?.remove();
    copy.querySelectorAll('a').forEach((a) => {
        a.removeAttribute('href');
        a.tabIndex = -1;
    });
    wrapper.appendChild(copy);
    form.prepend(wrapper);

    const value = (name) => form.querySelector(`[name="${name}"]`)?.value ?? '';
    const update = () => {
        copy.classList.remove('format-buttons-rounded', 'format-buttons-square');
        copy.classList.add('format-buttons-' + (value('selectform') || 'rounded'));
        copy.dataset.labelmode = value('btn_labelmode');
        copy.querySelectorAll('[data-for="format-buttons-btn"]').forEach((button) => {
            const id = button.dataset.id;
            const label = button.querySelector('[data-for="format-buttons-label"]');
            const icon = value(`s${id}_icon`).trim();
            const own = value(`s${id}_label`).trim();
            if (label) {
                if (icon) {
                    label.innerHTML = `<i class="${iconClasses(icon)}"></i>`;
                } else {
                    label.textContent = own || label.dataset.number || label.textContent;
                }
            }
            const selected = button.classList.contains('is-selected');
            const colour = hex6(value(`s${id}_${selected && hex6(value(`s${id}_selcolor`)) ? 'selcolor' : 'color'}`));
            if (colour) {
                button.style.setProperty('--format-buttons-bg', colour);
                button.style.setProperty('--format-buttons-color', textOn(colour));
                button.style.setProperty('--format-buttons-accent', colour);
            } else {
                const bg = selected ? value('bgcolor_selected') : value('bgcolor');
                const fg = selected ? value('fontcolor_selected') : value('colorfont');
                button.style.setProperty('--format-buttons-bg', bg || 'var(--bs-primary)');
                button.style.setProperty('--format-buttons-color', fg || '#fff');
            }
        });
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
};

/**
 * Enhances a form.
 *
 * @param {String} selector Form selector.
 */
export const init = async(selector) => {
    const form = document.querySelector(selector);
    if (!form) {
        return;
    }
    const [colour, choose, preview] = await Promise.all([
        getString('colourpicker', 'format_buttons'),
        getString('iconpicker_choose', 'format_buttons'),
        getString('preview', 'format_buttons'),
    ]);
    if (form.querySelector('[data-fb-icon]')) {
        loadBootstrapIcons();
    }
    form.querySelectorAll('[data-fb-colour]').forEach((input) => addColourPicker(input, colour));
    form.querySelectorAll('[data-fb-icon]').forEach((input) => addIconPicker(input, choose));
    if (form.querySelector('fieldset[id^="id_tab_"]')) {
        addPreview(form, preview);
        makeTabs(form);
    }
};
