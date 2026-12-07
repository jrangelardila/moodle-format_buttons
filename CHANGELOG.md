## [2025041711] - 2025-04-18

### Changed
- Restructured all renderer classes and Mustache templates.
- Updated plugin structure to match Moodle’s official guidelines.

> ⚠️ The previous structure was compatible with early versions of Moodle 4.1 (pre-stable).  
> This update ensures full compatibility with Moodle 5.x.

------------

## [2025042000] - 2025-04-20

### Changed
- Add two class in section: selector and navigation.
- Changed default configs.
- Added cache to save the last section where the user was.
------------

## [2026120700] - 2026-12-06 (2.0.0)

### Added
- Icon per section instead of the number: every icon of Font Awesome 6 (included in Moodle) and Bootstrap Icons
  (bundled in the plugin, loaded only on the pages that use it), by category, with search.
- Colour per section, kept in its content (top border, links and primary buttons), and an optional colour when selected.
- Short label per section, instead of the number.
- Button text modes: number with the name in a tooltip, number and name below, or name only (pill buttons).
- Header of the selected section ("Section 2 of 8", name, icon and completion progress) and previous/next cards.
- Animations: none, subtle or lively. Nothing moves for users who prefer reduced motion.
- "Customise buttons" panel on the course page, also in the course menu.
- Capability `format/buttons:customise` (cloned from `moodle/course:update`).

### Changed
- Colours typed in the course settings are validated before they are stored.

### Upgrade
- Existing courses keep their look: the animation and the section header are stored off for them.
