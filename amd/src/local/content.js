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
 * Course content of the Buttons format.
 *
 * The page displays the section buttons and one section, but the core course content component would insert every
 * course section in the page when the section list changes (add, duplicate, move or delete a section), breaking the
 * page. The buttons and the displayed section come from the server, so this component opens the right section page
 * instead, and keeps the buttons up to date when a section is hidden, shown or renamed.
 *
 * @module     format_buttons/local/content
 * @copyright  2026 Jhon Rangel <jrangelardila@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Component from 'core_courseformat/local/content';
import Config from 'core/config';
import Url from 'core/url';
import Pending from 'core/pending';
import Tooltip from 'theme_boost/bootstrap/tooltip';

export default class ButtonsContent extends Component {

    /**
     * Constructor hook.
     *
     * @param {Object} descriptor the component descriptor
     */
    create(descriptor) {
        super.create(descriptor);
        this.name = 'format_buttons_content';
        this.selectors.BUTTONSNAV = `[data-region='format-buttons-nav']`;
        this.selectors.BUTTON = `[data-for='format-buttons-btn']`;
        this.selectors.BUTTONNAME = `[data-for='format-buttons-name']`;
        this.selectors.BUTTONHIDDEN = `[data-for='format-buttons-hidden']`;
        this.selectors.BUTTONCAPTION = `[data-for='format-buttons-caption']`;
        this.classes.BUTTONHIDDEN = 'is-hidden';
        // Ids of the sections with a place in the course, when the state was loaded.
        this.listedSections = null;
    }

    /**
     * Initial state ready method.
     *
     * @param {Object} state the state data
     */
    stateReady(state) {
        super.stateReady(state);
        this.listedSections = this._getListedSections(state);
    }

    /**
     * Component watchers: the ones of core plus the section buttons.
     *
     * @returns {Array} of watchers
     */
    getWatchers() {
        const watchers = super.getWatchers();
        if (!this.reactive.supportComponents) {
            return watchers;
        }
        return [
            ...watchers,
            {watch: `section.visible:updated`, handler: this._refreshButton},
            {watch: `section.title:updated`, handler: this._refreshButton},
        ];
    }

    /**
     * Ids of the listed sections (not the delegated ones), as strings.
     *
     * @param {Object} state the full state object
     * @returns {String[]}
     */
    _getListedSections(state) {
        return this.reactive.getExporter().listedSectionIds(state).map((id) => String(id));
    }

    /**
     * Id of the section displayed below the buttons.
     *
     * @returns {String|null}
     */
    _getSelectedSectionId() {
        const nav = this.getElement(this.selectors.BUTTONSNAV);
        const id = nav?.dataset.selectedsectionid ?? '0';
        return id === '0' ? null : id;
    }

    /**
     * The section list changed: open the new section, or reload the displayed one.
     *
     * Overrides the core method, which would insert every section in the page.
     *
     * @param {Object} param
     * @param {Object} param.state the full state object.
     */
    _refreshCourseSectionlist({state}) {
        const listed = this._getListedSections(state);
        const previous = this.listedSections ?? listed;
        // Subsections also change the course section list, but they are not listed and are reloaded with their parent.
        if (listed.join(',') === previous.join(',')) {
            return;
        }
        this.listedSections = listed;

        const added = listed.filter((id) => !previous.includes(id));
        const selected = this._getSelectedSectionId();
        let url;
        if (added.length) {
            // A new section (added or duplicated): open it.
            url = Url.relativeUrl('/course/section.php', {id: added[added.length - 1]});
        } else if (selected && listed.includes(selected)) {
            // Sections moved or deleted: the buttons and their numbers change, so reload the displayed section.
            url = Url.relativeUrl('/course/section.php', {id: selected});
        } else {
            // The displayed section was deleted.
            url = Url.relativeUrl('/course/view.php', {id: Config.courseId});
        }
        // The page is left, so the pending is not resolved: tests wait for the new page.
        new Pending('format_buttons/content:reloadpage');
        window.location.assign(url);
    }

    /**
     * Update the button of a section that was hidden, shown or renamed.
     *
     * @param {Object} param
     * @param {Object} param.element the section state data
     */
    _refreshButton({element}) {
        const button = this.getElement(`${this.selectors.BUTTON}[data-id='${element.id}']`);
        if (!button) {
            return;
        }
        button.classList.toggle(this.classes.BUTTONHIDDEN, !element.visible);
        button.querySelectorAll(this.selectors.BUTTONHIDDEN).forEach((item) => {
            item.hidden = !!element.visible;
        });
        if (element.title !== undefined) {
            // Bootstrap tooltips keep the title in their own attribute.
            const tooltip = Tooltip.getInstance(button);
            if (tooltip) {
                button.setAttribute('data-bs-original-title', element.title);
                tooltip.setContent({'.tooltip-inner': element.title});
            } else {
                button.title = element.title;
            }
            button.querySelectorAll(`${this.selectors.BUTTONNAME}, ${this.selectors.BUTTONCAPTION}`).forEach((name) => {
                name.textContent = element.title;
            });
        }
    }
}
