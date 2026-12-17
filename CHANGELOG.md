# Changelog

All notable changes to Course Manager for Joomla.

## 1.19.0 – 2026-12

- **New: the content plugin can hide the search field** with `searchbox="0"`, e.g.
  `{coursemanager search="Kids yoga" searchbox="0"}`. The preset search still filters the list.

## 1.18.6 – 2026-12

- **Fixed: the number of dates in the course list led to an empty list** if the dates of that course were
  inactive (since 1.18.5). The link now sets the status filter to "All", so the list matches the number.

## 1.18.5 – 2026-12

- **The list of course dates hides inactive dates by default.** Active and cancelled dates are shown; select
  "Inactive" or "All" in the status filter to see the others (as Joomla's article list does with its own states).
- **Newest dates first.** The list is sorted by start date, descending. Joomla remembers filters and sorting for
  the session: if you still see the old order, use "Clear" in the search tools or log in again.

## 1.18.4 – 2026-12

- **The sub menu entry "Dashboard" is back, now visible for everybody who may manage the component.** Its link has
  no `option` (`index.php?view=cpanel&dashboard=coursemanager`), so Joomla does not check the right of `com_cpanel`
  (which only administrators have) for it. Opened through this entry, the sidebar keeps "Course Manager" expanded
  and marks the entry as active.
- **Known behaviour of Joomla's dashboard icon:** On a dashboard page that is opened with the icon next to the menu
  entry, Joomla 6.2 does not expand the sub menu (the entry gets `mm-active` without an open list, and clicking it
  does nothing). Use the sub menu entry "Dashboard" instead; this is a behaviour of Joomla's menu script
  (`admin-menu.es6.js`), not of this extension.

## 1.18.3 – 2026-12

- **The overview is reachable for course managers.** The sub menu entry "Dashboard" is removed: Joomla checks the
  right of the linked component (`com_cpanel`), which only administrators have, so everybody else never saw it. The
  overview opens with the dashboard icon next to "Course Manager" in the menu, which has no such check.
- **New cards get the access level "Public"** (as the dashboard modules in Joomla's own installation) instead of the
  site's default access level. With a default such as "Special" the cards were invisible to groups that are not part
  of that level. A card is still shown only to users with the right "Access Administration Interface" for the
  component. Existing cards keep their access level; if they are hidden from your managers, set it in
  *System → Administrator Modules* (position `cpanel-coursemanager`, batch "Set access level").

## 1.18.2 – 2026-12

- **Prices follow the language.** Amounts are shown with the decimal and thousands separators of the active
  language (Joomla's `DECIMALS_SEPARATOR` and `THOUSANDS_SEPARATOR`), e.g. `1.580,00 EUR` in German instead of
  `1580.00 EUR`. This applies to lists, the finance view, the dashboard card, the public date list and the mails.
- **Dashboard card module:** the module now offers the standard fields "Alternative Layout" and "Caching" (as
  `mod_quickicon`). Caching stays off by default, new cards are created without cache.

## 1.18.1 – 2026-12

- **The overview page is now Joomla's own dashboard.** The component declares the dashboard `coursemanager` in its
  manifest (`<dashboards>` and the menu parameter `dashboard`, see the Joomla manual, "Dashboard"), and Joomla
  renders the cards itself. The own overview view and its stylesheet are gone; the cards look and behave like the
  ones of the Joomla home dashboard (icon left, cog right, Joomla's "Add module to dashboard" tile). The menu shows
  the dashboard icon next to "Course Manager", and the sub menu entry "Dashboard" opens it.
- **The cards moved to the module position `cpanel-coursemanager`.** An update moves existing cards from
  `cpanel-com-coursemanager` automatically; order, titles and settings are kept. New cards are created through the
  module model of com_modules, as Joomla does for its own dashboards, with the default access level of the site.
- **Changes you will notice:** Joomla's dashboard page has no toolbar of its own, so the buttons "Mail templates"
  and "Options" and the captcha hint are no longer shown there. Mail templates stay under *System → Mail
  Templates*; the options are in the toolbar of the component's lists. Clicking "Course Manager" in the menu now
  opens the course list.

## 1.18.0 – 2026-12

- **New overview page in the backend: cards you arrange yourself.** Like the Joomla home dashboard, the overview
  shows administrator modules of the position `cpanel-com-coursemanager`; every card is an instance of the new
  administrator module `mod_coursemanager_dashboard` (parameter "Card" and "Icon"). Order, title, icon,
  publishing and access level are set in **System → Administrator Modules**; a card can also be hidden in its
  menu on the page, and "Add module to dashboard" adds more cards. The setting is shared by all managers.
  The package creates the default cards on installation, and on an update if the position has no card yet; after
  that the cards belong to you and updates leave them alone. Titles are stored as text in the language of the
  installing administrator.
- **The cards:**
  - *Needs action:* open payments, open refunds, unconfirmed bookings (older than the configured days) and open
    requests of dates to come, dates with a free place and a waiting list. Each links to the filtered list.
  - *Upcoming dates (14 days)* with occupancy bar, "fully booked" and waiting list badges.
  - *Needs attention:* dates that are nearly empty shortly before the start, whose registration deadline is
    close with places left, or that are fully booked with a queue.
  - *Bookings per week* (12 weeks) with the cancellation rate of the last 90 days; *Most booked courses*.
  - *Money this month:* paid, refunded and the amount still open (hidden while all are zero).
  - *Activities:* latest bookings, cancellations, payments and refunds, each with its own label
    (a cancellation shows the last change of the booking).
  - *Totals* (courses, dates, bookings; not published by default).
- **Utilization now counts only dates to come** instead of all dates ever held.
- New options tab **Overview** (components → Course Manager → Options): thresholds for "unconfirmed after
  (days)", "nearly empty" (start within days, below percent) and "registration deadline near (days)".
- The package now contains four extensions. No database change.

## 1.17.0 – 2026-12

- **Registration deadline is required and ends the free cancellation:** every date needs a registration deadline
  (it must not be after the start). It is the end of the free cancellation, so operators can state it in their
  terms by reference to the date. It is shown in the date list and in the booking dialog, and the new mail
  placeholder `{CANCEL_UNTIL}` prints it in the mails (default texts of the confirmation mail include it).
  Existing dates without a deadline keep working (the start counts), but need a deadline the next time they are saved.
- **Waiting list entries and requests can be withdrawn until the start** with the link of the mail (non-binding),
  also after the registration deadline.
- Hints after the end of the cancellation period refer to the operator's cancellation terms.

## 1.16.1 – 2026-12

- **Date and time format follows the site language:** dates and times were output in a fixed German pattern
  (`d.m.Y H:i`), also on English or multilingual sites and in the mails. They now use Joomla's own language
  constants (`DATE_FORMAT_LC4` date, `DATE_FORMAT_LC5` date and time), so each language shows its usual format.
  Only the time of day has no core constant (`COM_COURSEMANAGER_TIME_FORMAT`). The unused constant
  `COM_COURSEMANAGER_DATETIME_FORMAT` was removed. Language overrides can adapt the format per site.
  Thanks to the Joomla forum for the hint.

## 1.16.0 – 2026-12

- **Cancellation confirmation:** a visitor who cancels a booking with the link of the booking mail now gets
  a confirmation mail (new mail template "Cancellation confirmed (to participants)", System → Mail Templates).
  It is sent for every successful visitor cancellation, also for waiting list requests. The "place available"
  mail to the managers is unchanged. The template is created when updating.

## 1.15.5 – 2026-12

- **Mails:** since 1.15.0 no mail of the component was sent (booking confirmation, manager notification,
  "place freed", date cancelled). The mailer was registered in the component's own container, which
  `Factory::getContainer()` does not see; the failure was only written to the log. The mailer is now part of
  the component class and is fetched with `bootComponent('com_coursemanager')->getBookingMailer()`.
- **Update from versions before 1.15:** the mail templates were not created during the update (the installer
  passed an expression to `insertObject()`, which PHP 8.5 rejects).
- Note for operators: Users → Mail Templates → Options → Mail Format must be "HTML" or "Both", otherwise
  only the plain text part is sent.

## 1.15.4 – 2026-12

- Housekeeping, no functional change: removed unused language strings (former mail editor and validation
  texts), replaced references to project documents in code comments, comments in the SQL files are English,
  `LegacyMailText` is now `MailPlaceholderConverter`, the update migration in the package installer is a
  separate class inside `script.php`, and the asset registry carries the current version.

## 1.15.3 – 2026-12

- **CSRF check:** controllers use `$this->checkToken()` as documented (the booking form keeps its JSON answer
  with `checkToken('post', false)`).
- **Database queries:** the finance overview now binds all values (prepared statement instead of `quote()`),
  and the booking search binds the search text directly (as Joomla's own components do).
- **Module:** `mod_coursemanager` gets its helper (`DateListHelper`) from a HelperFactory registered in the
  service provider, the pattern of Joomla's own modules. Output is unchanged.

## 1.15.2 – 2026-12

- **Import upload:** the file is now checked with Joomla's upload check (`MediaHelper::canUpload`: file name,
  extension, size, MIME type). Only `.json` files up to 20 MB are accepted; nothing is stored in the options.
- **Edit forms:** the administrator edit views (booking, course, date, trainer) can only be opened through the
  edit task, as in Joomla's own components. Opening an edit URL directly redirects to the list.
- Code style: line endings (LF) and PSR-12 corrections according to the Joomla coding standard; no functional change.

## 1.15.1 – 2026-12

- **Update from 1.11 and earlier:** the former options for sender, reply-to and closing text are now also
  carried over when no mail text had been edited (a copy of the default text in the site language is created
  with the sender settings and the closing text). Before, these values were lost in that case. Sender
  settings still only apply while “Per Template Mail Settings” is enabled in the Mail Templates options.

## 1.15.0 – 2026-12

- **Joomla standard for mail settings:** the options for sender address, sender name, reply-to and the
  default closing text are gone. Sender and reply-to are set per mail template (System → Mail Templates →
  Options → “Per Template Mail Settings”, then Settings on the template); the closing text is part of the
  template text. The `{FOOTER}` tag no longer exists.
- **Permissions are Joomla permissions only:** the “manager group” option is gone. The manager area and
  its edit rights follow the component permissions (Options → Permissions: “Access Administration Interface”,
  “Edit”). Manager notification mails go to users with the Manage permission who have “Receive System
  Emails” enabled (plus the trainer).
- **Spam protection is Joomla's captcha:** the own honeypot field, the per-IP rate limit (option and table)
  are removed. Select a default captcha in the Global Configuration (Joomla 6.1+ ships “CAPTCHA – Proof of
  Work”); the dashboard warns while none is selected.
- **Update:** values of the removed options are copied once into the migrated templates (sender, reply-to
  as per-template settings; the closing text is inserted into the text).

## 1.14.1 – 2026-12

- **Cleanup (no functional change):** database access moved out of views and helpers into models
  (cancel handling in its own `CancelModel`, rate limit in the booking model, recipient count in the date
  model). The mailer is registered as a service in the component container instead of a static factory.

## 1.14.0 – 2026-12

- **Mails use Joomla's mail templates:** the four mails (booking confirmation, manager notification,
  place available, date cancelled) are now edited under System → Mail Templates (extension
  “Course Manager”; there is a button on the dashboard). The own template editor is gone. Placeholders
  are written `{PARTICIPANT_NAME}`, `{COURSE_TITLE}` and so on. The default texts are language constants.
- **Update:** templates you edited are copied once for the site language (placeholders converted, saved as
  HTML text). The old table is kept for now.
- **Mail format:** the format (plain text, HTML or both) and the HTML layout are set in the options of the
  Mail Templates (Joomla default: plain text). Set “Both” or “HTML” to send the formatted mail as before.
- The legacy import writes its mail texts into the Joomla mail templates, too.

## 1.13.0 – 2026-12

- **Booking form on Joomla's form framework:** the public booking form is now defined in
  `forms/public_booking.xml` and validated with form rules (`BookingName`, `BookingPhone`) through the booking
  model, like core components do. Field ids are unique per list on the page.
- **Captcha:** the form uses the captcha plugin selected under System → Global Configuration → Default
  Captcha (nothing is shown if none is selected). With a captcha the form is sent as a normal page
  request instead of in the background.
- **Template overrides:** if you override `layouts/datelist.php`, update the field names
  (`jform[name]`, `jform[email]`, … instead of `name`, `email`, …) and use the new `$form` variable.

## 1.12.0 – 2026-12

- **SEF URLs:** the component now has a site router (Joomla `RouterView`). The cancel link in the
  participant mail reads `/<date-list-menu-alias>/<token>` (or `/component/coursemanager/cancel/<token>`
  without a date list menu item) instead of `?view=cancel&token=…`. Old cancel links keep working.
- **No user group is created on installation any more** and the installer no longer changes global
  permissions. Create your own group (Users → Groups), grant it the component rights under
  Options → Permissions and select it as *Manager group*. Existing sites keep their group.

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
