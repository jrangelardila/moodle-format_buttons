Icon catalogue of format_buttons
================================

icons/catalogue.json lists the icons of the picker: Font Awesome Free (the version included in Moodle) and
Bootstrap Icons (bundled in icons/bootstrap-icons, MIT licence). It is generated, with the scoped stylesheet
icons/bootstrap-icons/bootstrap-icons.css, by icons/build/build_catalogue.mjs.

To update:
1. Download the Font Awesome Free npm package of the version in lib/thirdpartylibs.xml (it has the metadata folder):
   https://registry.npmjs.org/@fortawesome/fontawesome-free/-/fontawesome-free-<version>.tgz
2. Download the Bootstrap Icons npm package and its source code of the same version (the categories are in docs):
   https://registry.npmjs.org/bootstrap-icons/-/bootstrap-icons-<version>.tgz
   https://github.com/twbs/icons/archive/refs/tags/v<version>.tar.gz
3. Extract them and run:
   node icons/build/build_catalogue.mjs <fontawesome package> <bootstrap-icons package> <bootstrap-icons source>
4. Update the version in thirdpartylibs.xml.
