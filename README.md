<p align="center">
  <img src="logo.png" alt="Course Manager logo" width="480">
</p>

# Course Manager for Joomla 6

Course and booking management for Joomla: publish your course dates, let visitors book online,
manage bookings, waiting lists and payments, and keep track of income and costs.

Course Manager is a package of four extensions that work together:

| Extension | What it does |
|---|---|
| **Component** `com_coursemanager` | Backend administration, public date list with booking, cancellation page, manager area in the frontend |
| **Module** `mod_coursemanager` | Shows the date list with booking at a template position |
| **Administrator module** `mod_coursemanager_dashboard` | One card of the overview page in the backend (needs action, upcoming dates, money, trends, …) |
| **Content plugin** `plg_content_coursemanager` | Shows the date list with booking inside articles via `{coursemanager}` |

Module and plugin contain no booking logic of their own. They use the component, so every
embedding behaves exactly the same, and several lists with different filters can appear on one
page.

## New since the first release (1.3.0)

| Version | New |
|---|---|
| 1.19 | **The search field can be hidden:** `searchbox="0"` in the content plugin placeholder, e.g. for a fixed date list of one course inside an article |
| 1.18 | **Overview page with cards you arrange yourself:** needs action (open payments, refunds, requests, waiting lists), upcoming dates, dates that need attention, bookings per week, money of the month, activities. Cards are administrator modules (order, title, icon, publishing in System → Administrator Modules); since 1.18.1 on Joomla's own dashboard; since 1.18.5 the list of dates hides inactive dates and shows the newest first (1.18.6: the date count in the course list opens all dates of the course) |
| 1.16 | **Cancellation confirmation:** visitors who cancel with the link of the booking mail get a confirmation mail; 1.16.1: dates and times follow the language of the site (Joomla language constants); 1.17: registration deadline is required and ends the free cancellation (`{CANCEL_UNTIL}` in mails), waiting list entries can be withdrawn |
| 1.15 | **Joomla standard everywhere:** mail sender and reply-to per mail template, permissions only through Joomla permissions, spam protection by Joomla's captcha (own honeypot and rate limit removed). 1.15.5 fixes mail sending and the mail templates created on update; set Mail Templates → Options → Mail Format to “Both” or “HTML” |
| 1.14 | **Mails use Joomla's mail templates** (System → Mail Templates): the own template editor is gone, edited texts are carried over on update |
| 1.13 | **Booking form on Joomla's form framework** with the captcha selected in the Global Configuration |
| 1.12 | **SEF URLs** with a site router (cancel link `/<menu-alias>/<token>`); no user group is created on installation any more |
| 1.11 | **Article per course:** “Learn more” in the date list and in the booking dialog. **New booking dialog** in two columns with a selectable colour |
| 1.9 | Date list in the backend shows per date whether everyone has agreed to photos |
| 1.8 | Voluntary **photo consent** in the booking form, stored with the booking |
| 1.7 | Optional mandatory **terms and conditions** checkbox |
| 1.6 | **Cancelling a date** informs participants by email on request |
| 1.5 | **Course series**, price per booking, refunds, costs per session, finances by payment date. Hardened booking form (1.5.1) |
| 1.4 | Simpler administration: contact data is edited in the booking, “Anonymise” in the booking list |

Details in the [changelog](CHANGELOG.md).

## Features

**For visitors**
- List of upcoming dates with live search, free places, price, location and course description.
- Series show how many sessions they have, the rule (e.g. “every Monday”) and all dates.
- “Learn more” link to a Joomla article about the course, in the list and in the booking dialog.
- Booking in a two-column dialog (stacked on phones) with course, period, location and scope beside
  the form. Its colour can be chosen in the options. No account needed.
- Name, email, optional phone, privacy checkbox; optional mandatory terms checkbox and voluntary
  photo consent.
- Free place → booking is confirmed immediately. Date full or registration deadline passed →
  registration on the waiting list.
- Confirmation email with a personal cancellation link. Cancelling is possible until the
  registration deadline (or until the start of the date).
- Accessible (keyboard, screen readers, focus handling in dialogs) and responsive.

**For course managers (backend)**
- Courses, dates, trainers, bookings (with the person's name, email and phone).
- Per course a Joomla article with more information; the edit view shows the shortcode that lists
  the course dates inside that article.
- Photo consent: visible per booking, per date in the date list (everyone agreed or not) and clearable
  when withdrawn.
- Dates with capacity (empty = unlimited), price, registration deadline, location, trainer,
  notes and any number of cost items (e.g. room rent, material), charged once or per session.
- Course series: one date with several sessions (e.g. every Monday for ten weeks), generated
  from a rule with exception days and booked only as a whole. Single sessions can be moved,
  cancelled or added.
- Bookings: change status (open, confirmed, request, waiting list, cancelled), waiting list
  position, price of the booking, “paid on” date, refunds, correct name, email and phone. Manual bookings for phone registrations (no emails sent).
- Overview page of cards you arrange yourself (administrator modules): what needs action, upcoming dates with occupancy, dates that need attention, bookings per week, money of the month and the latest activities.
- Financial overview per year, by course start or by payment date (cash basis): dates held,
  confirmed bookings, expected and paid income, open amounts, refunds, costs, result. CSV export for the bookkeeping (opens directly in Excel).
- Email texts for participant mail, manager mail, “place available” and cancellation mail are Joomla mail
  templates (**System → Mail Templates**), with placeholders.
- Cancelling a date: after a question, everybody booked or waiting can be informed by email.
- Bookings can be anonymised: name, email and phone are removed, bookings and payments stay.
- Import of existing data (see below).

**For course managers (frontend)**
- Menu item “Course management (manager area)”: key figures, upcoming and past dates.
- Participant list per date with contact links, status change, “mark as paid” and manual
  booking. Printable (with a “present” column) and usable on a phone. Shows who may be
  photographed.
- List of all bookings with search and status filter.

**Security**
- Overbooking is prevented by a database lock, even with simultaneous bookings.
- CSRF tokens on all write actions; spam protection with the Joomla captcha (select a default captcha in the Global Configuration).
- Names may not contain web addresses and phone numbers only digits and `+ - / ( )`.
- Email addresses of managers are never shown in public responses.
- Deleting courses with dates or dates with bookings is refused; deleting bookings asks for
  confirmation.

## Requirements

- Joomla 6.2 or newer
- PHP 8.3 or newer
- MySQL or MariaDB
- Working email delivery in the global Joomla configuration

Languages: English (en-GB) and German (de-DE).

## Installation

1. Download `pkg_coursemanager-<version>.zip` from the [releases](../../releases).
2. In the Joomla backend open **System → Install → Extensions** and upload the ZIP file.
3. The package installs the component, the two modules and the content plugin. It also
   - creates the Joomla mail templates for the four emails (**System → Mail Templates**),
   - enables the content plugin,
   - creates the cards of the overview page (administrator modules in the position `cpanel-coursemanager`).

The installer does **not** create user groups, users or menu items and does not change any global
permissions. You set those up in the next section.

Updates are installed the same way; data and settings are kept.

> **Uninstalling deletes all course data** (courses, dates, bookings, participants). Make a
> backup first.

## Setup after installation

Do the steps in this order. Steps 1 to 3 are needed once, before visitors can book.

### 1. Spam protection (captcha)

The booking form is protected by the Joomla captcha. Without one only the CSRF token protects it.

1. **System → Plugins:** make sure a captcha plugin is enabled. Joomla 6.1 and newer include
   “CAPTCHA – Proof of Work”; it needs no keys but requires HTTPS.
2. **System → Global Configuration → Site → Default Captcha:** select it and save.
3. **Optional – change the captcha text:** after the check the box shows “Verified”. If you prefer other
   wording, override the language constant under **System → Languages → Overrides** (language, area *Site*,
   “New”; type the constant by hand, the search does not find it): `PLG_CAPTCHA_POWCAPTCHA_VERIFIED` (after the
   check), `PLG_CAPTCHA_POWCAPTCHA_LABEL` (before), `PLG_CAPTCHA_POWCAPTCHA_VERIFYING` (during),
   `PLG_CAPTCHA_POWCAPTCHA_WAITALERT` (for screen readers). Example: “Spam protection passed”. The texts come
   from the Joomla plugin, not from Course Manager; overrides are per site and language and survive updates.

The Course Manager dashboard shows a warning as long as no default captcha is selected.

### 2. Options

**Components → Course Manager → Options** (administrators only):

- *Website address*: e.g. `https://www.example.org`, used for the cancel link in the emails.
  Fill it in if `live_site` is empty in the Joomla configuration.
- *Privacy page*: menu item of your privacy policy, linked in the booking form (required).
- *Terms and conditions page* (optional): menu item of your terms. If selected, they must be accepted when booking.
- *Photo consent* (optional): voluntary checkbox, custom text possible (`{{privacy_link}}`). Withdrawal: clear the field on the booking. The date list shows per date whether everyone has consented.
- *Booking dialog colour*: colour of the course column, buttons and checkboxes (pick a dark one, it carries white text).

### 3. Managers and permissions

Super Users can do everything and need no setup. For other people who manage courses:

1. **Users → Groups → New:** create a group, e.g. “Course Managers” (parent: *Registered*).
2. **Users → Manage:** add the accounts to that group.
3. **Components → Course Manager → Options → Permissions**, select the group and set
   - *Access Administration Interface* = Allowed (backend and manager area in the frontend),
   - *Edit* = Allowed (change status and payments); *Create* and *Delete* as needed.
4. Only if the people should work in the **backend**: **System → Global Configuration → Permissions**,
   select the group and set *Administrator Login* = Allowed. For the frontend manager area alone this is not needed.
5. Managers who should **receive the booking emails** need *Receive System Emails* = Yes in their user
   account (**Users → Manage → Edit**). The trainer of a date always gets the mail of his or her dates.

Joomla's own groups *Manager* and *Administrator* already inherit these permissions; you can use them
instead of an own group.

### 4. Content and pages

1. **Create content:** trainers, courses, then dates. Optionally pick an article with more information per
   course; the date list links to it.
2. **Public page:** create a menu item of type **Course Manager → Date list with booking**.
3. **Manager area (optional):** create a menu item of type
   **Course Manager → Course management (manager area)**, ideally in a menu that is only visible
   to logged-in users.

### 5. Emails

The email texts are Joomla mail templates: **System → Mail Templates** (extension “Course Manager”;
there is also a button on the Course Manager dashboard).

- Adapt the texts. Keep `{CANCEL_LINK}` in the participant template so visitors can cancel.
- Joomla sends plain text by default. To send the HTML text, open **Mail Templates → Options** and set
  *Mail Format* to “Both” (or HTML).
- Sender and reply-to are the global Joomla values (**Global Configuration → Server → Mail**). To use
  other values for these emails, switch on *Per Template Mail Settings* in **Mail Templates → Options**,
  then open the template and use its *Mail Settings* section.

### 6. Check

Make a test booking on the public page with your own email address. You should receive the confirmation,
the cancel link in it should work, and the managers should receive the notification. If something is
missing:

| Symptom | Likely cause |
|---|---|
| Warning on the dashboard | No default captcha selected (step 1) |
| Booking form shows no captcha | The selected captcha plugin is disabled |
| No emails at all | Mail delivery not working in the Global Configuration; see `administrator/logs/com_coursemanager.php` |
| Participant mail arrives, manager mail does not | Manager lacks *Access Administration Interface* for the component or *Receive System Emails* |
| Cancel link points to the wrong address | *Website address* option (step 2) |
| Emails show as plain text only | *Mail Format* (step 5) |
| Manager cannot open the manager area | Group lacks *Access Administration Interface* (step 3), or the menu item is not visible to the user |

## The overview page

**Components → Course Manager → Overview.** Each card is an administrator module (type “Course Manager – overview
card”) in the position `cpanel-coursemanager`, so you handle the cards like the ones of the Joomla home dashboard:

- **On the page:** the cog of a card offers *Edit* and *Unpublish*; *Add module to dashboard* adds a card.
- **System → Administrator Modules** (filter the position `cpanel-coursemanager`): drag the cards to change the
  order, publish or unpublish them, rename them, set the access level.
- **In a card:** *Card* chooses what it shows (needs action, upcoming dates, needs attention, bookings per week,
  money this month, most booked courses, activities, totals), *Icon* is a Joomla icon class such as `icon-bell`.
  A card can be added several times.
- **Thresholds** of the hints (unconfirmed after how many days, nearly empty, registration deadline near):
  Components → Course Manager → Options → *Overview*.

The setting is shared by all managers (Joomla has no layout per user). The default cards are created on
installation, and on an update only if the position has no card yet; updates never change your cards afterwards.
Card titles are saved as text in the language of the administrator who installed the package. Only people who may
manage Course Manager see the cards.

## Showing the date list

### Menu item “Date list with booking”

| Option | Meaning |
|---|---|
| Courses | Only dates of these courses (empty = all active courses) |
| Preset search | Search field pre-filled with this text |
| Number of dates | At most this many dates (0 = all) |
| Embed | Transparent display without background |
| Button texts | Own texts for the book and waiting list buttons |

The URL parameter `?search=…` pre-fills the search as well.

### Module

**Content → Site Modules → New → Course Manager – date list.** Same options as the menu item.
The module cache is always off, so free places are always current.

### Content plugin

Write a placeholder into an article:

```
{coursemanager}
{coursemanager search="Yoga" limit="3"}
{coursemanager search="Kids yoga" searchbox="0"}
{coursemanager courses="3,5" book="Sign up" waitlist="Join list" embed="1"}
```

| Attribute | Meaning |
|---|---|
| `search` | Preset search |
| `searchbox` | `0` = hide the search field; the preset search still filters |
| `courses` | Comma-separated course IDs |
| `limit` | Number of dates |
| `book`, `waitlist` | Button texts |
| `embed` | `1` = without background |

In the plugin options you can define a second placeholder name, e.g. `courses` for
`{courses …}`.

## Booking rules

| Status | Occupies a place | Set by |
|---|---|---|
| Confirmed | yes | public booking with a free place, or manager |
| Open | yes | manager (and imported data) |
| Waiting list | no | public booking when full or after the deadline, or manager |
| Request | no | manager (and imported data) |
| Cancelled | no | visitor via cancellation link, or manager |

- Free places = capacity − (confirmed + open).
- Without a registration deadline, the start of the date counts as deadline.
- Past dates and dates of inactive courses are not shown publicly.
- Emails are sent for public bookings (participant + managers + trainer of the date) and for
  cancellations via the link (“place available” to the managers). Status changes of a
  booking by managers send no emails. A failed email never cancels a booking; errors are written to
  `administrator/logs/com_coursemanager.php`.
- When a **date** is set to “Cancelled”, the form asks twice: whether to cancel and whether to
  inform. All confirmed, open, waiting-list and request bookings are set to “Cancelled”; if
  confirmed, they get an email. Payments stay recorded. Reactivating does not restore statuses.
  Past dates send nothing.
- No automatic move-up from the waiting list: managers decide who gets a freed place.

## Email placeholders

In the mail templates the tags are written in curly braces, e.g. `{PARTICIPANT_NAME}`:

`{PARTICIPANT_NAME}`, `{PARTICIPANT_EMAIL}`, `{PARTICIPANT_PHONE}`, `{COURSE_TITLE}`,
`{COURSE_LOCATION}`, `{TRAINER_NAME}`, `{START_AT}`, `{END_AT}`, `{SESSIONS}` (course series), `{SESSIONS_ROW}`,
`{PRICE}`, `{STATUS_LABEL}`,
`{CANCEL_LINK}` (participant mail), `{OPEN_REQUESTS}` (“place available” mail).

Values are HTML-escaped in the HTML text. Joomla's default mail format is plain text; choose “Both” or HTML under Mail Templates → Options to send the HTML text.

## Finance

**Course Manager → Finances** shows one calendar year. Every booking keeps the price it was
booked at (adjustable per booking).

- *By course start*: dates starting in the year.
- *By payment date* (cash basis): payments and refunds dated in the year, whatever the course date.
  Costs have no payment date and count in the year the course starts.

- *Expected income* = sum of the prices of confirmed bookings
- *Paid income* = prices of bookings with a “paid on” date, minus refunds
- *Open* = confirmed but not yet paid
- *Costs* = cost items of the dates (items “per session” × sessions taking place)
- *Result* = paid income − costs
- *Held* = dates whose start has passed and that are not cancelled

The CSV export uses semicolons, decimal commas and UTF-8 with BOM.

## Privacy

- Every booking creates its own participant record. Participants are not merged by email
  (one email address is often used for several people). That is why there is no separate
  participant administration: contact data is maintained in the booking.
- **Anonymise** removes name, email and phone and invalidates cancellation links, but keeps the
  booking for the bookkeeping. **Delete** removes the booking including its participant record.
- A photo consent is stored as the time it was given; clearing that field records a withdrawal.

## Import

**Course Manager → Import** reads a JSON file in the format `coursemanager-import`, version 1. Import requires the “Configure Options” permission (normally administrators).
Use “Check only” for a dry run first.

- Existing data is never changed or deleted; imported records get new IDs.
- The mapping of old to new IDs is stored per `source`. Importing the same source again only
  adds records that were not imported yet, so a newer export can be imported at the switch-over
  without duplicates.
- All or nothing: on any error nothing is saved.
- Times are converted from `timezone` to UTC.
- Email templates are only imported for types that do not have a template yet.
- Option “Import open bookings as confirmed”.

Example:

```json
{
  "format": "coursemanager-import",
  "version": 1,
  "source": "old-system",
  "timezone": "Europe/Berlin",
  "trainers": [
    {"id": 1, "name": "Jane Doe", "email": null, "phone": null, "bio": null, "photo_url": null,
     "state": 1, "created": "2025-01-10 09:00:00", "modified": null}
  ],
  "courses": [
    {"id": 7, "title": "Yoga for beginners", "description": "<p>…</p>", "state": 1,
     "created": "2025-01-10 09:00:00", "modified": null}
  ],
  "dates": [
    {"id": 12, "course_id": 7, "trainer_id": 1, "start_at": "2025-03-01 10:30:00",
     "end_at": "2025-03-01 12:00:00", "registration_deadline": "2025-02-22 18:00:00",
     "location": "Studio", "max_participants": 10, "price": "20.00", "notes": null,
     "status": "active", "registrations_count": 0, "created": "2025-01-10 09:00:00",
     "modified": null}
  ],
  "participants": [
    {"id": 100, "name": "John Smith", "email": "john@example.org", "phone": null,
     "confirmed_at": null, "created": "2025-02-01 08:15:00"}
  ],
  "bookings": [
    {"id": 500, "date_id": 12, "participant_id": 100, "status": "bestaetigt",
     "waitlist_position": null, "paid_at": null, "created": "2025-02-01 08:15:00",
     "modified": null}
  ],
  "mail_templates": [
    {"type": "participant", "subject": "Your booking", "body_html": "<p>…</p>",
     "created": null, "modified": null}
  ]
}
```

- `id` values are the IDs of the source system and only used for references and the mapping.
- Date/time values: `YYYY-MM-DD HH:MM:SS` in `timezone`; `null` or `0000-00-00…` = empty.
- Date `status`: `active`, `inactive`, `cancelled`. Booking `status`: `offen` (open),
  `bestaetigt` (confirmed), `anfrage` (request), `warteliste` (waiting list),
  `storniert` (cancelled).
- Template `type`: `participant`, `admin`, `slot_freed`, `date_cancelled`.

## Customising the output

Template overrides are supported:

- Date list (all three embeddings): `templates/<template>/html/layouts/com_coursemanager/datelist.php`
- Views: `templates/<template>/html/com_coursemanager/<view>/…`
- Module: `templates/<template>/html/mod_coursemanager/default.php`

Styles: `media/com_coursemanager/css/datelist.css` and `manage.css` (overridable via the
template's media folder).

## Permissions

The component uses the Joomla permissions only (Options → Permissions). Nothing is created or changed on installation. The manager area in the frontend is available to users with the “Access Administration Interface” permission of the component; changing status and payments needs “Edit” as well. Manager notification emails go to users with the “Access Administration Interface” permission who have “Receive System Emails” enabled, plus the trainer of the date.

## License

GNU General Public License version 2 or later, see `LICENSE.txt`.

© 2026 CourseManager Contributors
