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
 * Builds icons/catalogue.json and the scoped Bootstrap Icons stylesheet.
 *
 * Usage (see icons/readme_moodle.txt):
 *   node build_catalogue.mjs <fontawesome-free package dir> <bootstrap-icons package dir> <bootstrap-icons repo dir>
 *
 * @package    format_buttons
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readFileSync, writeFileSync, readdirSync, copyFileSync} from 'node:fs';
import {join, dirname} from 'node:path';
import {fileURLToPath} from 'node:url';

const [fadir, bidir, birepo] = process.argv.slice(2);
const out = join(dirname(fileURLToPath(import.meta.url)), '..');

// Library category => plugin category.
const FACATS = {
    'accessibility': 'health', 'alert': 'interface', 'alphabet': 'symbols', 'animals': 'nature', 'arrows': 'arrows',
    'astronomy': 'science', 'automotive': 'transport', 'buildings': 'places', 'business': 'business', 'camping': 'nature',
    'charity': 'health', 'charts-diagrams': 'business', 'childhood': 'home', 'clothing-fashion': 'home', 'coding': 'technology',
    'communication': 'communication', 'connectivity': 'technology', 'construction': 'tools', 'design': 'arts',
    'devices-hardware': 'technology', 'disaster': 'nature', 'editing': 'interface', 'education': 'education', 'emoji': 'symbols',
    'energy': 'science', 'files': 'files', 'film-video': 'media', 'food-beverage': 'food', 'fruits-vegetables': 'food',
    'gaming': 'arts', 'gender': 'people', 'halloween': 'home', 'hands': 'people', 'holidays': 'home', 'household': 'home',
    'humanitarian': 'health', 'logistics': 'transport', 'maps': 'places', 'maritime': 'transport', 'marketing': 'business',
    'mathematics': 'education', 'media-playback': 'media', 'medical-health': 'health', 'money': 'business', 'moving': 'transport',
    'music-audio': 'media', 'nature': 'nature', 'numbers': 'symbols', 'photos-images': 'media', 'political': 'people',
    'punctuation-symbols': 'symbols', 'religion': 'people', 'science': 'science', 'science-fiction': 'arts',
    'security': 'security', 'shapes': 'symbols', 'shopping': 'business', 'social': 'communication', 'spinners': 'interface',
    'sports-fitness': 'sports', 'text-formatting': 'interface', 'time': 'time', 'toggle': 'interface',
    'transportation': 'transport', 'travel-hotel': 'places', 'users-people': 'people', 'weather': 'nature', 'writing': 'education',
};
const BICATS = {
    'Real world': 'objects', 'Files & Folders': 'files', 'Devices': 'technology', 'Communications': 'communication',
    'Arrows': 'arrows', 'UI & Keyboard': 'interface', 'Media': 'media', 'Shapes': 'symbols', 'Brand': 'brands',
    'Weather': 'nature', 'Graphics': 'arts', 'Alerts & Status': 'interface', 'Transportation': 'transport', 'People': 'people',
    'Date & Time': 'time', 'Typography': 'interface', 'Commerce': 'business', 'Emoji': 'symbols', 'Badges': 'symbols',
    'Layout': 'interface', 'Security': 'security', 'Entertainment': 'arts', 'Tools': 'tools', 'Geo': 'places',
    'Buildings': 'places', 'Travel': 'places', 'Apps': 'technology', 'Medical': 'health', 'Data': 'business',
};
// Shown first in the picker.
const RECOMMENDED = [
    'fa-solid fa-book', 'fa-solid fa-book-open', 'fa-solid fa-graduation-cap', 'fa-solid fa-chalkboard-user',
    'fa-solid fa-flask', 'fa-solid fa-microscope', 'fa-solid fa-calculator', 'fa-solid fa-laptop-code',
    'fa-solid fa-pencil', 'fa-solid fa-pen-to-square', 'fa-solid fa-clipboard-check', 'fa-solid fa-list-check',
    'fa-solid fa-video', 'fa-solid fa-headphones', 'fa-solid fa-comments', 'fa-solid fa-users',
    'fa-solid fa-lightbulb', 'fa-solid fa-puzzle-piece', 'fa-solid fa-rocket', 'fa-solid fa-trophy',
    'fa-solid fa-flag-checkered', 'fa-solid fa-star', 'fa-solid fa-globe', 'fa-solid fa-language',
    'fa-solid fa-earth-americas', 'fa-solid fa-brain', 'fa-solid fa-chart-line', 'fa-solid fa-scale-balanced',
    'fa-solid fa-palette', 'fa-solid fa-music', 'fa-solid fa-heart-pulse', 'fa-solid fa-person-running',
    'fa-solid fa-house', 'fa-solid fa-circle-info', 'fa-solid fa-circle-question', 'fa-solid fa-file-lines',
    'bi bi-book', 'bi bi-journal-bookmark', 'bi bi-mortarboard', 'bi bi-easel', 'bi bi-pencil-square',
    'bi bi-clipboard-check', 'bi bi-lightbulb', 'bi bi-puzzle', 'bi bi-rocket-takeoff', 'bi bi-trophy',
    'bi bi-award', 'bi bi-camera-video', 'bi bi-chat-dots', 'bi bi-people', 'bi bi-calculator', 'bi bi-code-slash',
    'bi bi-globe-americas', 'bi bi-translate', 'bi bi-graph-up', 'bi bi-palette', 'bi bi-music-note-beamed',
    'bi bi-flag', 'bi bi-house', 'bi bi-info-circle', 'bi bi-question-circle', 'bi bi-file-earmark-text',
];

const slug = (s) => s.toLowerCase().replace(/\s*\+\s*/g, '-').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const terms = (list, name) => [...new Set(list.map((t) => String(t).toLowerCase()).filter((t) => t && t !== name))].slice(0, 8);
const icons = new Map();

// Font Awesome Free: categories.yml (category => icons) and icon-families.json (styles and search terms).
const facat = {};
let current = null;
let inicons = false;
for (const line of readFileSync(join(fadir, 'metadata/categories.yml'), 'utf8').split('\n')) {
    let m;
    if ((m = line.match(/^([a-z0-9-]+):$/))) {
        current = m[1];
        inicons = false;
    } else if (/^ {2}icons:/.test(line)) {
        inicons = true;
    } else if (inicons && (m = line.match(/^ {4}- (.+)$/))) {
        (facat[m[1].replace(/['"]/g, '')] ??= new Set()).add(current);
    } else if (/^ {2}\S/.test(line)) {
        inicons = false;
    }
}
const unknown = new Set();
const families = JSON.parse(readFileSync(join(fadir, 'metadata/icon-families.json'), 'utf8'));
for (const [name, info] of Object.entries(families)) {
    for (const {family, style} of info.familyStylesByLicense?.free ?? []) {
        if (family !== 'classic') {
            continue;
        }
        const cats = new Set();
        if (style === 'brands') {
            cats.add('brands');
        } else {
            for (const c of facat[name] ?? []) {
                const s = slug(c);
                if (!FACATS[s]) {
                    unknown.add(s);
                }
                cats.add(FACATS[s] ?? 'objects');
            }
        }
        icons.set(`fa-${style} fa-${name}`, {l: info.label ?? name, c: cats, t: terms(info.search?.terms ?? [], name)});
    }
}

// Bootstrap Icons: the font map (name => codepoint) and the docs front matter (categories and tags).
const bimap = JSON.parse(readFileSync(join(bidir, 'font/bootstrap-icons.json'), 'utf8'));
const docs = join(birepo, 'docs/content/icons');
const bidoc = {};
for (const file of readdirSync(docs)) {
    const text = readFileSync(join(docs, file), 'utf8');
    const front = text.split('---')[1] ?? '';
    const list = (key) => (front.match(new RegExp(`^${key}:\\n((?:\\s+- .+\\n?)+)`, 'm'))?.[1] ?? '')
        .split('\n').map((l) => l.replace(/^\s+- /, '').trim()).filter(Boolean);
    bidoc[file.replace(/\.md$/, '')] = {title: front.match(/^title: (.+)$/m)?.[1], cats: list('categories'), tags: list('tags')};
}
let css = '';
for (const [name, code] of Object.entries(bimap)) {
    const doc = bidoc[name] ?? {cats: [], tags: []};
    const cats = new Set(doc.cats.map((c) => {
        if (!BICATS[c]) {
            unknown.add(c);
        }
        return BICATS[c] ?? 'objects';
    }));
    if (!cats.size) {
        cats.add('objects');
    }
    icons.set(`bi bi-${name}`, {l: doc.title ?? name, c: cats, t: terms(doc.tags, name)});
    css += `.fbbi-${name}::before{content:"\\${code.toString(16)}"}\n`;
}
for (const name of RECOMMENDED) {
    if (!icons.has(name)) {
        throw new Error(`Recommended icon not found: ${name}`);
    }
    icons.get(name).c.add('recommended');
}
if (unknown.size) {
    console.warn('Categories without mapping (in "objects"):', [...unknown].join(', '));
}

const catalogue = {
    versions: {fontawesome: JSON.parse(readFileSync(join(fadir, 'package.json'))).version,
        bootstrapicons: JSON.parse(readFileSync(join(bidir, 'package.json'))).version},
    categories: ['recommended', 'education', 'science', 'communication', 'files', 'media', 'technology', 'arts', 'people',
        'nature', 'places', 'transport', 'business', 'health', 'sports', 'food', 'home', 'time', 'security', 'tools',
        'interface', 'arrows', 'symbols', 'objects', 'brands'],
    // Icon class => [label, category indexes, search terms].
    icons: {},
};
for (const [name, icon] of [...icons].sort((a, b) => a[0].localeCompare(b[0]))) {
    catalogue.icons[name] = [icon.l, [...icon.c].map((c) => catalogue.categories.indexOf(c)), icon.t.join(' ')];
}
writeFileSync(join(out, 'catalogue.json'), JSON.stringify(catalogue));

// The font is used only through the fbbi classes, so it cannot clash with another copy of Bootstrap Icons.
writeFileSync(join(out, 'bootstrap-icons/bootstrap-icons.css'),
    `/* Bootstrap Icons ${catalogue.versions.bootstrapicons} (MIT), scoped to format_buttons. Generated by build/build_catalogue.mjs. */\n` +
    `@font-face{font-display:block;font-family:"format-buttons-bi";` +
    `src:url("fonts/bootstrap-icons.woff2") format("woff2"),url("fonts/bootstrap-icons.woff") format("woff")}\n` +
    `.fbbi::before{display:inline-block;font-family:"format-buttons-bi"!important;font-style:normal;font-weight:normal!important;` +
    `font-variant:normal;text-transform:none;line-height:1;vertical-align:-.125em;-webkit-font-smoothing:antialiased;` +
    `-moz-osx-font-smoothing:grayscale}\n` + css);
for (const f of ['bootstrap-icons.woff2', 'bootstrap-icons.woff']) {
    copyFileSync(join(bidir, 'font/fonts', f), join(out, 'bootstrap-icons/fonts', f));
}
copyFileSync(join(bidir, 'LICENSE'), join(out, 'bootstrap-icons/LICENSE'));
console.log(`${Object.keys(catalogue.icons).length} icons`);
