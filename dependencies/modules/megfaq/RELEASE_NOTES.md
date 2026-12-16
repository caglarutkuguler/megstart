# Product FAQ and Customer Questions - Shared Answers, Ask a Question and One FAQ Page — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 1.4.0

### New
- Your shared questions can be shown on the home page. The entries set to every product are listed on the home page in the order you gave them, six by default and twenty at most, with a link to the FAQ page. Entries written for one product are left out, and so is the ask form. Two new settings under Where it shows: Show questions on the home page and Questions on the home page
- Off after an update, on after a new install. Updating from an earlier version adds nothing to your home page until you switch it on. On a new install the list is on, and it stays invisible until you publish a shared entry
- No extra script. The home page gets the module's stylesheet only; the list opens and closes without JavaScript. With the setting off the home page loads nothing from the module
- The heading on the home page uses your theme's own home heading size
- New texts in 9 languages

## 1.3.2

### Improved
- The "Ask a question" form looks like the rest of your shop. Fields, the consent box and the button use the theme's own styles (form-control, form-check, btn btn-primary) on Classic, Hummingbird and their child themes, and the FAQ page search box is the theme's input too. The module no longer sets its own grey background, borders or focus outline
- Mistakes are shown where they are. Each field is checked before the question is sent; the message appears right under the field, is announced to screen readers and moves the focus to the first field to correct. Required fields carry an asterisk
- Easier to fill in. The e-mail field opens the e-mail keyboard on phones, name and e-mail tell the browser what they hold, and for a signed-in customer they are filled in by the browser from the shop's customer data, so the product page itself carries no personal data and stays safe to cache
- One click, one question. The send button shows "Sending..." and is locked once the form is sent
- Controls are at least 44 px high; the update clears compiled templates and the combined CSS/JS cache

## 1.3.1

### Improved
- If the module cannot find your back office folder, the button opens your shop instead of a broken link

### Fixed
- The "a customer asked a question" e-mail now links to your back office. The button that should open the module's configuration page had no address in front of it, so it did nothing. It now opens the configuration page of the module in your back office; if you are not signed in you are asked to sign in first, and PrestaShop asks you to confirm the link once
- The French version of the e-mails ships with the module. Until now it existed only on shops where it had been created by hand. The shopper's "your question has been answered" e-mail is also available in French
