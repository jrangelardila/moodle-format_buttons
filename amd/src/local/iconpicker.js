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
 * Icon picker: every icon of Font Awesome and Bootstrap Icons, by category, with search.
 *
 * @module     format_buttons/local/iconpicker
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Modal from 'core/modal';
import ModalEvents from 'core/modal_events';
import Config from 'core/config';
import {getStrings} from 'core/str';

/** Icons rendered per batch, while scrolling. */
const BATCH = 240;

let cataloguePromise = null;

/**
 * Loads the catalogue (once per page).
 *
 * @returns {Promise<Object>}
 */
const loadCatalogue = () => {
    if (!cataloguePromise) {
        const url = `${Config.wwwroot}/course/format/buttons/icons/catalogue.json?v=${Config.jsrev}`;
        cataloguePromise = fetch(url).then((response) => response.json()).then((data) => {
            data.list = Object.entries(data.icons).map(([name, [label, cats, terms]]) => ({
                name, label, cats, lib: name.startsWith('bi ') ? 'bi' : 'fa',
                search: `${name} ${label} ${terms}`.toLowerCase(),
            }));
            return data;
        });
    }
    return cataloguePromise;
};

/**
 * Adds the Bootstrap Icons stylesheet of the plugin to the page, if it is not there.
 */
export const loadBootstrapIcons = () => {
    if (document.querySelector('link[data-fb-bi]')) {
        return;
    }
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = `${Config.wwwroot}/course/format/buttons/icons/bootstrap-icons/bootstrap-icons.css?v=${Config.jsrev}`;
    link.dataset.fbBi = 1;
    document.head.appendChild(link);
};

/**
 * CSS classes of an icon (Bootstrap Icons use the plugin's own prefix).
 *
 * @param {String} name Icon name, as stored.
 * @returns {String}
 */
export const iconClasses = (name) => (name.startsWith('bi bi-') ? `fbbi fbbi-${name.slice(6)}` : name);

/**
 * Opens the picker.
 *
 * @param {Object} options
 * @param {String} options.current Selected icon, if any.
 * @returns {Promise<String|null>} The chosen icon, '' for "no icon", or null if cancelled.
 */
export const pickIcon = async({current = ''} = {}) => {
    loadBootstrapIcons();
    const [catalogue, strings] = await Promise.all([loadCatalogue(), loadStrings()]);
    const s = strings;

    const body = document.createElement('div');
    body.className = 'format-buttons-iconpicker';
    body.innerHTML = `
        <div class="d-flex flex-wrap gap-2 mb-2">
            <input type="search" class="form-control flex-grow-1" data-fb="search" placeholder="${s.search}"
                aria-label="${s.search}">
            <div class="btn-group" role="group" aria-label="${s.library}">
                <button type="button" class="btn btn-outline-secondary active" data-lib="" aria-pressed="true">${s.all}</button>
                <button type="button" class="btn btn-outline-secondary" data-lib="fa" aria-pressed="false">Font Awesome</button>
                <button type="button" class="btn btn-outline-secondary" data-lib="bi" aria-pressed="false">Bootstrap Icons</button>
            </div>
            <button type="button" class="btn btn-outline-danger" data-fb="none">${s.none}</button>
        </div>
        <div class="d-flex gap-3">
            <div class="format-buttons-iconpicker-cats list-group" data-fb="cats" role="group" aria-label="${s.categories}"></div>
            <div class="flex-grow-1 min-w-0">
                <div class="small text-muted mb-1" data-fb="count" aria-live="polite"></div>
                <div class="format-buttons-iconpicker-grid" data-fb="grid" role="listbox" aria-label="${s.icons}"
                    tabindex="-1"></div>
            </div>
        </div>`;

    const cats = body.querySelector('[data-fb="cats"]');
    const grid = body.querySelector('[data-fb="grid"]');
    const count = body.querySelector('[data-fb="count"]');
    const search = body.querySelector('[data-fb="search"]');
    const state = {cat: current ? -1 : 0, lib: '', text: '', items: [], shown: 0};

    const allcat = document.createElement('button');
    allcat.type = 'button';
    allcat.className = 'list-group-item list-group-item-action py-1';
    allcat.dataset.cat = '-1';
    allcat.textContent = s.all;
    cats.appendChild(allcat);
    catalogue.categories.forEach((cat, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'list-group-item list-group-item-action py-1';
        button.dataset.cat = String(index);
        button.textContent = s['cat_' + cat] ?? cat;
        cats.appendChild(button);
    });

    let resolve;
    const result = new Promise((r) => {
        resolve = r;
    });
    let chosen = null;

    const modal = await Modal.create({title: s.title, body, large: true, removeOnClose: true});

    const choose = (name) => {
        chosen = name;
        modal.hide();
    };

    const renderBatch = () => {
        const fragment = document.createDocumentFragment();
        const end = Math.min(state.shown + BATCH, state.items.length);
        for (let i = state.shown; i < end; i++) {
            const icon = state.items[i];
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'format-buttons-iconpicker-icon btn btn-light';
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', icon.name === current ? 'true' : 'false');
            option.setAttribute('aria-label', icon.label);
            option.title = `${icon.label} (${icon.name})`;
            option.dataset.icon = icon.name;
            option.tabIndex = -1;
            option.innerHTML = `<i class="${iconClasses(icon.name)}" aria-hidden="true"></i>`;
            fragment.appendChild(option);
        }
        state.shown = end;
        grid.appendChild(fragment);
    };

    const refresh = () => {
        const words = state.text.toLowerCase().split(/\s+/).filter(Boolean);
        state.items = catalogue.list.filter((icon) => (state.cat < 0 || icon.cats.includes(state.cat))
            && (!state.lib || icon.lib === state.lib) && words.every((w) => icon.search.includes(w)));
        // The selected icon first, so it is visible when the picker opens.
        state.items.sort((a, b) => (b.name === current) - (a.name === current));
        state.shown = 0;
        grid.innerHTML = '';
        renderBatch();
        count.textContent = s.count.replace('{$a}', state.items.length);
        const first = grid.querySelector('[role="option"]');
        if (first) {
            first.tabIndex = 0;
        }
        cats.querySelectorAll('[data-cat]').forEach((button) => {
            const active = Number(button.dataset.cat) === state.cat;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    // Render more icons when the end of the grid is visible.
    grid.addEventListener('scroll', () => {
        if (state.shown < state.items.length && grid.scrollTop + grid.clientHeight > grid.scrollHeight - 200) {
            renderBatch();
        }
    });
    let timer = null;
    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            state.text = search.value;
            // Search in every category.
            if (state.text && state.cat >= 0) {
                state.cat = -1;
            }
            refresh();
        }, 150);
    });
    cats.addEventListener('click', (e) => {
        const button = e.target.closest('[data-cat]');
        if (button) {
            state.cat = Number(button.dataset.cat);
            refresh();
        }
    });
    body.querySelectorAll('[data-lib]').forEach((button) => button.addEventListener('click', () => {
        state.lib = button.dataset.lib;
        body.querySelectorAll('[data-lib]').forEach((b) => {
            b.classList.toggle('active', b === button);
            b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
        });
        refresh();
    }));
    body.querySelector('[data-fb="none"]').addEventListener('click', () => choose(''));
    grid.addEventListener('click', (e) => {
        const option = e.target.closest('[data-icon]');
        if (option) {
            choose(option.dataset.icon);
        }
    });
    // Arrow keys move in the grid (roving tabindex), Enter chooses.
    grid.addEventListener('keydown', (e) => {
        const options = [...grid.querySelectorAll('[role="option"]')];
        const index = options.indexOf(document.activeElement);
        if (index < 0) {
            return;
        }
        const columns = Math.max(1, Math.round(grid.clientWidth / options[0].offsetWidth));
        const moves = {ArrowRight: 1, ArrowLeft: -1, ArrowDown: columns, ArrowUp: -columns, Home: -index,
            End: options.length - 1 - index};
        if (moves[e.key] !== undefined) {
            e.preventDefault();
            const next = options[Math.max(0, Math.min(options.length - 1, index + moves[e.key]))];
            options[index].tabIndex = -1;
            next.tabIndex = 0;
            next.focus();
            if (next === options[options.length - 1] && state.shown < state.items.length) {
                renderBatch();
            }
        }
    });

    modal.getRoot().on(ModalEvents.hidden, () => resolve(chosen));
    modal.getRoot().on(ModalEvents.shown, () => search.focus());
    refresh();
    modal.show();
    return result;
};

/**
 * Strings of the picker.
 *
 * @returns {Promise<Object>}
 */
const loadStrings = async() => {
    const keys = ['iconpicker', 'iconpicker_search', 'all', 'iconpicker_none', 'iconpicker_categories', 'iconpicker_icons',
        'iconpicker_count', 'iconpicker_library'];
    const cats = ['recommended', 'education', 'science', 'communication', 'files', 'media', 'technology', 'arts', 'people',
        'nature', 'places', 'transport', 'business', 'health', 'sports', 'food', 'home', 'time', 'security', 'tools',
        'interface', 'arrows', 'symbols', 'objects', 'brands'];
    const values = await getStrings([...keys, ...cats.map((c) => 'iconcat_' + c)].map((key) => ({
        key, component: key === 'all' ? 'core' : 'format_buttons',
    })));
    const s = {title: values[0], search: values[1], all: values[2], none: values[3], categories: values[4], icons: values[5],
        count: values[6], library: values[7]};
    cats.forEach((c, i) => {
        s['cat_' + c] = values[keys.length + i];
    });
    return s;
};
