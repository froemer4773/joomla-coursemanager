# Changelog

All notable changes to Course Manager for Joomla.

## 1.11.1 – 2026-12

- Fixed: the photo consent checkbox in the booking dialog was not aligned with the other checkboxes.
- Booking dialog: tidier buttons at medium and small widths, a wider form column on tablets and a
  more compact course summary on phones.

## 1.11.0 – 2026-12

- **More information per course:** select a Joomla article in the course. The date list shows
  “Learn more” under the course name and the booking dialog links to it (new tab). The course edit view
  shows the shortcode that lists the course dates inside the article. Adds a database column.
- **New booking dialog:** two columns with the course summary beside the form (stacked on phones).
  New option “Booking dialog colour”. Template overrides of `datelist.php` keep the old dialog.
- Fixed: the close button of the dialogs could appear without a cross, depending on the template.

## 1.9.0 – 2026-12

- **Photo consent per date:** the date list in the backend has a new column (only if the photo consent
  is enabled): a green check if all confirmed and open bookings have consented, a red cross if at least
  one has not, plus the numbers. It links to the bookings of the date, where missing consents are marked.

## 1.8.0 – 2026-12

- **Photo consent:** optional, voluntary checkbox in the booking form (off by default, never
  pre-checked). The time of consent is stored with the booking, shown in the booking list and in the
  participant list of the manager area, and can be cleared in the backend when consent is withdrawn.
  The text can be replaced in the options; `{{privacy_link}}` links to the privacy page. Enable it
  under Options → Booking. Template overrides of `datelist.php` need the checkbox added.

## 1.7.0 – 2026-12

- **Terms and conditions:** new option “Terms and conditions page”. When a menu item is selected, the
  booking form shows a second mandatory checkbox with a link to it. Select it under Options → Booking
  after updating. If you override `datelist.php` in your template, add the checkbox there first,
  otherwise bookings are rejected.

## 1.6.1 – 2026-12

- **Cancelled dates:** setting a date to “Cancelled” asks for confirmation and then whether the
  participants should be informed. Confirmed, open, waiting-list and request bookings are set to
  “Cancelled” and, if confirmed, get an email. Past dates send nothing.
- New email template “Date cancelled (to participants)” with a ready-to-use default text.

## 1.5.1 – 2026-12

- Security hardening of the public booking form: names are limited to 80 characters and may not
  contain web addresses; phone numbers may only contain digits, spaces and `+ - / ( )`.
- The booking rate limit also holds for parallel requests and counts IPv6 addresses per /64.
- New option “Website address” for the cancel link in the emails. Please fill it in after updating.
- Email links in the manager area encode the address.
- On new installations the group Course Managers no longer gets “Configure Options” (options,
  permissions and import are for administrators). Existing permissions are not changed by the update;
  revoke the right under Options → Permissions.

## 1.5.0 – 2026-12

- **Course series:** a date can consist of several sessions (e.g. every Monday from January to
  March). Sessions are generated from a rule (weekdays, time, first/last day, interval, exception
  days, daylight saving time handled) and can then be moved, cancelled or added one by one.
  A series is booked, counted and paid as a whole; its start and end follow the first and last session.
- Frontend: series show “Course series · n sessions”, the rule (e.g. “every Monday, 18:00–19:30”),
  the price “for all n sessions”, an expandable list of all sessions and a note in the booking dialog.
- Every booking stores its own price (taken from the date when booking, adjustable for discounts
  or a late start). Existing bookings get the current price of their date on update.
- Refunds per booking (amount and date).
- Cost items can be charged “per session” (amount × sessions taking place).
- Financial overview: switch between “by course start” and “by payment date” (cash basis);
  the CSV export follows the chosen view and lists the number of sessions.
- Email placeholders `{{sessions}}` and `{{price}}`; the default templates list the sessions of a series.
- Manager area: series show their sessions (printable) and stay under “upcoming” until their last session.

## 1.4.0 – 2026-12

- The separate participant administration (menu item “Participants” and dashboard tile) is gone:
  every booking has its own participant, so the list only repeated the bookings.
- Name, email and phone are now edited directly in the booking.
- “Anonymise” is now an action in the booking list. Deleting a booking also removes its
  participant record.
- The booking search also covers the phone number.

## 1.3.1 – 2026-12

- Package name shown after installation is now “Course Manager” in all languages
  (matches the Joomla Extensions Directory entry).

## 1.3.0 – 2026-12

First public release.

### Component `com_coursemanager`
- Backend: dashboard, courses, dates (with cost items), bookings, participants, trainers,
  email templates, financial overview per year with CSV export, import.
- Frontend: date list with live search and booking dialog (menu item), cancellation page for
  the link in the participant email, manager area for course managers (menu item).
- Booking rules: free place → confirmed; full or after the registration deadline → waiting list
  with position. Protection against overbooking (database lock), honeypot, rate limit per IP,
  email validation, privacy checkbox.
- Bookings can be marked as paid; participants can be anonymised (GDPR) while bookings stay for
  the bookkeeping; deleting asks for confirmation.
- Import of the JSON format `coursemanager-import` (dry run, all-or-nothing, repeatable without
  duplicates).

### Module `mod_coursemanager`
- Date list with booking at any template position, several instances per page.

### Plugin `plg_content_coursemanager`
- Placeholder `{coursemanager …}` in articles, optional second placeholder name.
