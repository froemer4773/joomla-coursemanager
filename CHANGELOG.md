# Changelog

All notable changes to Course Manager for Joomla.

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
