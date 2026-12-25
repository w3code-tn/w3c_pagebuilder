# Changelog

All notable changes to this project will be documented in this file.

---

## [14.0.1] - 2026-12-25

### Fixed
- **Title** The extension is now called "Page Builder" in the extension list of TYPO3 and in the TYPO3 Extension Repository, instead of its description.

## [14.0.0] - 2026-12-25

### Added
- **Palette of content elements** at the right of the page module, for TYPO3 13.4 and 14.3. It shows the elements of the "Create new content" wizard that the user may create on the page.
- **Drag and drop** of an element into the page. Only the positions where the element is allowed are shown.
- **Preview module** (EXT:viewpage) The palette is also available there: the positions are shown between the content elements of the website. Columns without visible content are in a list at the top.
- **Column containers** 50/50, 33/33/33, 33/66 and 66/33, with their rendering on the website. Needs the optional extension `b13/container`. Elements can be dropped into their columns in both modules.
- **Keyboard and click** Choose an element, then its position.
- **Names** of the elements on hover, or permanently in the expanded palette.
- **Page TSconfig** to hide the "Create new content" buttons or to disable the palette.
- **English and French** labels.
- **Automated tests** (`composer test`), run by GitHub Actions on TYPO3 13 and 14 together with the coding standards.
