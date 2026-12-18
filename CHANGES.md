# Changes

## 1.6.0 (2026-12-19)
- Early reminder e-mail (setting "days before", for example 7) in addition to the reminder sent a few hours before; an event that is already close only gets the short one.
- Optional thank-you e-mail after the event for people who were checked in (not sent when the survey e-mail is used).
- Door app: "Fast mode" (short confirmation between tickets) and a live entry counter on the camera screen.
- Public page: monthly calendar view next to the list, and a calendar feed (.ics) of all upcoming events.

## 1.5.5 (2026-12-18)
- Style check fixes (no change of behaviour).

## 1.5.4 (2026-12-14)
- Reworded the help text of the "Events" main menu entry setting for the published plugin (the entry can still be shown to everybody or kept for managers).

## 1.5.3 (2026-12-11)
- The side menu now fits its content: on phones the drawer no longer stretches to the bottom of the screen.

## 1.5.2 (2026-12-11)
- Shorter side menu: tighter spacing, and the collapse and appearance buttons share one row (icons only).

## 1.5.1 (2026-12-11)
- Phones: the side menu now closes when you choose "Models" (the page only scrolls to the models).

## 1.5.0 (2026-12-11)
- Event pages: breadcrumb, header with date and tickets, and tabs (Overview, Participants, Ticketing, Questionnaires,
  Communication, Guest welcome) with a sub-navigation of the pages of each tab. Badges show the number of participants
  and of people on the waiting list.
- Main action that follows the page (for example "Add a participant" on the registered people page).
- The side menu can be collapsed to icons (choice kept in the browser); the event menu moved to the tabs.

## 1.4.0 (2026-12-11)
- Organiser space redesigned: key figures as cards with icons, model cards with icons, rounded filters, refined tables
  with a fill gauge per event, readable status badges, framed form sections.
- Dark theme for the whole console, with a light / dark / automatic switch at the bottom of the side menu (choice
  kept in the browser; automatic follows the system).

## 1.3.1 (2026-12-11)
- Door app: QR codes are now read on every browser, including iPhone and Firefox, thanks to the bundled jsQR 1.4.0
  library (Apache 2.0, declared in thirdpartylibs.xml). It is used only when the browser has no built-in reader.

## 1.3.0 (2026-12-11)
- Door app redesigned: new look, light and dark themes following the phone, progress ring, animated result screens,
  viewfinder with scan line, icons.
- Sound and vibration on every check-in (different for accepted, already used and refused), with a button to mute.
- Torch and zoom in the camera view, on the browsers that allow them.
- Door app: a "Scan the QR code of my access" button on the sign-in screen reads the QR code of the invitation
  (shown in the operators page) with the camera and signs the operator in.

## 1.2.0 (2026-12-10)
- The check-in screens now use Moodle External Services instead of custom AJAX scripts: the offline ticket list and
  the synchronisation of the Moodle check-in page, and the door app (access code, no Moodle account), which calls
  login-free external functions. `scandata.php`, `scansync.php` and `operator_api.php` are removed.
- The door app keeps working offline and installs again from the same address; its cache is renewed automatically.
- New PHPUnit tests for the external functions (access code, brake on wrong codes, capabilities, offline sync).

## 1.1.2 (2026-12-04)
- Security: the check-in page only shows and validates tickets of the events the user may scan, and its live counters are limited to those events.
- Privacy: the last editor of an event is declared, exported and anonymised.
- The print styles apply only to the pages of the plugin.
- Added the LICENSE file and the Moodle file headers on every source file.
- Cache definitions and badge role suggestions use language strings.
- Waiting list updates use `$DB->set_field_select()`.

## 1.1.1 (2026-11-27)
- Moodle 5.3 support (tested on Moodle 5.0, 5.1, 5.2 and 5.3).
- QR codes are now drawn by the plugin: with PHP 8.4 and some OPcache JIT settings, the QR encoder
  of the PDF library failed and the tickets could not be generated.
- Finished events are shown as "Past" instead of "Open" on the dashboard and in the console.

## 1.1.0 (2026-11-27)
- Security: time slots and questions can only be changed from their own event; spreadsheet formulas
  neutralised in the participants export; co-organisers see the image of their draft events.
- Neutral wording (learner, institution) and neutral event templates.
- Behat tests (public list, booking, participants management).

## 1.0.1 (2026-11-26)
- Moodle coding style: the code passes the Moodle code checker, PHPDoc checker, Mustache, ESLint and Stylelint.
- JavaScript moved to AMD modules (`amd/src`), no inline scripts or event handlers any more.
- Door app page rendered from a Mustache template.
- PHPUnit tests; continuous integration with moodle-plugin-ci.

## 1.0.0
- First stable release: events, named QR tickets, waiting list, invitation lists, time slots,
  questionnaires, door app with offline mode, badges, participants management with change log,
  report with comparison between editions, people added from cohorts or courses.
