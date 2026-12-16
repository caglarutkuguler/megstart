# Quote Request Pro - Ask For a Custom Price — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 2.1.7

### Improved
- The quote form uses the theme's own form styles (form-control, form-check, alert, card, btn btn-primary) in the side block and in the floating dialog, so it matches Classic, Hummingbird and their child themes. The module no longer sets its own red accent, borders or fonts; the floating button is the theme's primary button
- The urgency choice is a proper group with a caption (fieldset / legend), and every radio button and checkbox has its own label
- Name, e-mail, phone, address, town and destination fields tell the browser what they hold (`autocomplete`); e-mail, phone and quantity open the matching keyboard on phones
- Each field is checked before sending; the message appears right under the field, is announced to screen readers and moves the focus to the first field to correct. The server now also answers with the field that is wrong, shown under that field
- The send button is locked with a "Sending your request..." label while the request runs, so a double click sends one request
- Controls are at least 44 px high. Stylesheet and scripts are versioned, and the update clears compiled templates and the combined CSS/JS cache

### Fixed
- The server's answers (missing product description, invalid e-mail, missing name, consent not given) were shown in English in every shop language; they are now translated in all nine languages

## 2.1.6

### New
- With multistore active, the configuration page shows a notice in the All shops and shop group contexts, and refuses to save settings, change a request's status or delete a request there, because those belong to a single shop. Pick one shop in the shop selector to do them

### Improved
- The logo in the quote e-mails is now read explicitly for the shop the request was sent from, like the shop name and the sender address already were

### Fixed
- Multistore only: opening the configuration page switched the back-office shop context to All shops and left it there for the rest of the request. The previous shop or group context is now restored, also after install

## 2.1.5

### New
- The configuration page links to the free MEG Venture Updates module, which installs updates for this module in one click. The line is hidden once that module is installed
