# Hero Slider - Full-Width Homepage Banner and Video — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 2.1.0

### New
- Multistore support. Each shop now has its own slides and shows only those. Slides are managed while a single shop is selected; in the All shops or shop-group context the configuration page explains this and refuses slide changes
- On upgrade, existing slides are kept for the default shop and, if you run more than one shop, copied to every other shop so nothing disappears from any storefront
- A slide image is deleted from disk only when no slide in any shop still uses it

## 2.0.4

### New
- The configuration page links to the free MEG Venture Updates module, which installs updates for this module in one click. The line is hidden once that module is installed

## 2.0.2

### Fixed
- Configure actions (positions, options, add / edit / delete / toggle / move) now require HTTP POST, so a forged GET link cannot delete slides or rewrite hero settings while an employee is logged in
- Slide links must be a web address (http or https) or a path on your own site. Script links such as javascript: are refused, because HTML escaping alone does not stop them
