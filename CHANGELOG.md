# Changelog

## Unreleased

### Added

- A real dashboard instead of the empty placeholder. It shows how much equipment is overdue, due in 30 days, in progress and pending, your own unfinished maintenance and visits, the most overdue equipment, the next 7 days, how much is on schedule, maintenance completed per month and the offices with the most overdue equipment. Administrators also see setup issues, such as devices without an equipment type. Filter the figures and charts by office and equipment type; the links to the Maintenance and Schedule pages keep your filters. Your own open work and the setup issues always show everything.
- A Schedule page with a month calendar of what is overdue, due, planned, done and expected in later cycles. Open a day to see its equipment by office and start, continue or view its maintenance. Filter it by office and equipment type, or show only your own planned visits. Beside the calendar, a panel sums up the month in view: its totals, the visits still to do and the offices with the most overdue and due equipment. Click a visit to open its day, or an office to show only that office.
- Plan visits from the Schedule page: pick a day, an office and its equipment, and add a note. You plan and change your own visits; administrators can do so for anyone. Planning never changes a due date, and you are warned when equipment would be serviced late. A visit is ticked off as its maintenance is completed, and one that was missed can be moved to another day.

- A Maintenance page that lists the equipment to service, with tabs for overdue, due soon (30 days), never serviced, in progress and pending. Filter it by office and equipment type, search it, and start or continue a maintenance from the list.
- Every maintenance now has its own number, such as PM-2026-00001, and a full page with its schedule, the equipment, the checklist and the result.
- Save a maintenance as pending when it can't be finished. Give a reason by typing it or tapping a common one. The answers are kept, and the equipment stays due until the maintenance is completed.
- Administrators can cancel a pending maintenance with a reason, for example when the equipment was returned or disposed of. The record is kept and the schedule doesn't change.
- Follow-up maintenance, for servicing equipment again without changing its next schedule.
- Take over someone else's maintenance: anyone can take over a pending one, and administrators can also take over one in progress.
- Equipment that was never serviced now gets a due date, counted from the day it was added to PMSS. Its first service starts its regular schedule.

- The Computer Maintenance Checklist for desktops and laptops, following the paper form: exterior, interior, software, utility and hardware sections with 66 items. Answers are Functional, Non-functional, Needs replacement or N/A, and Done, Not done or N/A for tasks. Every item has its own Remarks field.
- Open PDF on a completed log prints the form in the layout of the paper checklist, on one A4 page. Long remarks continue on more pages so nothing is cut off.
- Checklists can have sections, sub-items, header fields, a printed title and a revision box. Administrators can add, rename, reorder or remove all of them, and preview the printed document.
- A Document settings page, for administrators, where you manage document templates. Each has its own entity name, address, service line, logo and layout, and you can add, edit, duplicate or delete them. It starts with Legacy (the paper form's hospital name) and New (the current full name). Each checklist chooses the template it prints with. Editing a template also changes past logs that use it, and a template in use can't be deleted.
- Maintenance logs record the start and finish time, your position, and who verified the work. Computer name and specification are filled in from the device's last log. Set your position on your Profile page.

- Date and date-time pickers, a confirmation dialog, an unsaved-changes warning and tables that stack into cards on phones, ready for the maintenance screens.
- Searchable and multi-select pickers, charts, loading placeholders, breadcrumbs, a light/dark switch and PDF / Excel table exports, ready to use on new screens.

- A header on every page with breadcrumbs, a light/dark switch and your user menu. On phones it shows the page name instead of the breadcrumbs.
- A notice when you go offline, and a "Skip to main content" link for keyboard users.
- The maintenance data foundation, which no screens use yet. It covers equipment types (desktop, laptop, printer, server, network switch, router, UPS, scanner, projector), ICT devices (from the inventory system, or recorded locally when they exist only on paper), per-type checklists, maintenance logs and the actions taken. An hourly sync pulls ICT equipment from the inventory system once it is connected.
- A new Maintenance setup menu with three screens, for administrators only. Equipment types lets you add, edit and turn off types. IMS item mapping shows each ICT item from the inventory system, flags the ones that still need a type, and has a Sync now button. Checklists lets you build a checklist for each type. Once maintenance has been logged against a checklist, any change saves a new version, so past records keep the checklist they were done with.
- A Devices screen. Find any ICT equipment by property number, serial, brand, model or custodian, and filter by type, location, source or status (overdue dates are marked). Each device has a page with its details, maintenance history and equipment type. You can also record equipment that isn't in the inventory system yet: PMSS warns you when the serial is already recorded and refuses a property number that's already in use.
- Maintenance logging. Start a log from a device's page, work through its checklist on a phone or computer (large, coloured pass/fail and yes/no buttons that clearly show your answer, plus readings and notes), record the actions taken and the condition afterwards, and save it to finish later or complete it. Completing a log sets the device's next due date. Completed logs can't be changed.
- Equipment that exists only on paper is now sent to the inventory system for registration automatically (every 15 minutes). The device page shows its progress and, if the inventory system rejects it, the reason and a Resubmit button. Once the inventory system finalizes the record, the device gets its property number and keeps its maintenance history.
- The Devices, Equipment types, IMS item mapping and Checklists lists can be sorted. Click a column header, or use the Sort by menu on phones. Blank values always go last.

- A nightly full sync with the inventory system. Equipment it no longer lists as ICT becomes read-only and is marked "No longer listed". Its maintenance history stays, and it opens up again if the inventory system lists it again.

- Administrators can pull the latest data at any time with "Refresh from IMS" on the Devices and IMS item mapping pages. It updates the equipment, the answers to registration requests and the office list, and the next automatic update then follows about an hour later.
- The inventory system can ask PMSS to send its waiting registration requests straight away, using its own access token that can do nothing else. The next automatic send then follows about 15 minutes later.

### Changed

- The maintenance page now has two columns: the schedule, equipment details and recent history on the left, and the checklist on the right. The checklist scrolls in its own panel and is split into pages of at most 10 items, with a list of pages that shows how many items are answered. On phones it is one column, with the equipment details folded away.
- Remarks on a checklist item stay hidden behind "Add remark" until you need them.
- If something is missing when you complete a maintenance, the page opens at the first item to fix, with a clearer message.
- Due dates now stay on their original schedule, whether equipment is serviced early or late. For example, equipment serviced every year and due in June 2027 is next due in June 2028, even if it was serviced in January 2027.
- Equipment can have only one unfinished maintenance at a time, and everyone can see who has it.
- Equipment that still needs repair can't be marked as completed. Save the maintenance as pending until the repair is done.
- "Draft" is now "In progress", and "Save draft" is now "Save progress".
- The "Due or overdue" filter on the Devices page no longer includes read-only equipment.
- The finish time of a maintenance log starts empty. Leave it blank to use the time you complete the log.
- Updated ten of the PHP packages PMSS is built on, which fixes their known security issues.
- PMSS no longer shows when data was last updated from the inventory system, on the Devices and IMS item mapping pages or on a device's page.
- "Sync now" on the IMS item mapping page is replaced by "Refresh from IMS".
- If an automatic update from the inventory system fails, it is tried again after about five minutes instead of an hour.
- When you record equipment that isn't in the inventory system, you now pick its location from the official list of offices and units, the same list the inventory system uses. It is still optional, and a room or other detail can be typed separately.
- Pages now use the same card layout as the inventory system, with the search, filters and main button in a toolbar above each table.
- The first administrator account now comes from the `ADMIN_NAME`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` settings, the same way as the inventory system. In production, seeding stops if the email or password is missing.
- The login, forgot password, reset password and confirm password pages now use a card design with the hospital logo and app name, matching the inventory system.
- The sidebar now matches the inventory system. It can collapse to icons, and Configurations sits at the bottom (Profile, Security and Appearance for now).
- Muted text, badges and error messages are easier to read in light and dark mode.
- New look: emerald accent colour.
- Breadcrumbs on device, checklist and maintenance log pages now show the real name of the page.

### Fixed

- On phones, the maintenance page's buttons (Previous, Next, Save progress and Complete maintenance) no longer run off the edge of narrow screens, and they stay at the bottom of the screen in older browsers.
- Messages that pop up after saving now fit on narrow phones and no longer cover the maintenance page's buttons.
- On smaller laptop and tablet screens, the maintenance page no longer scrolls sideways or cuts off the buttons on the last page.
- Adding more than one action to a maintenance no longer crashes the page.
- Dates on a form no longer go blank when the page has been open for a minute or more.
- When you record equipment that isn't in the inventory system, pressing Escape, using the close button or clicking outside the form now asks before discarding what you entered. Only Cancel did before.
- Equipment type dropdowns now show "Choose an equipment type" until you pick one, instead of looking as if the first type was already chosen.
- If the inventory system answers with an error page during a sync, the sync now stops and changes nothing.
- Equipment on a renewed inventory document now shows as read-only and appears under the read-only filter.
- Registration requests with a very long location are no longer refused by the inventory system.
- When many registration requests are waiting, the newer ones now get checked too.
- Dates and times now follow Philippine time (`APP_TIMEZONE`, `Asia/Manila` by default), the same as the inventory system. They were 8 hours behind, so before 8 AM "today" and overdue dates could be a day off.
- Tables no longer touch the edge of their card, and on phones each row's action buttons sit on the right without an "Actions" label.
- Running the automated tests can no longer clear the local development database.

## 2026-12-24

### Added

- The Reports page now shows how much equipment you have and how much of it has been serviced in the dates you choose, by equipment type and by office. Each unit is serviced in these dates, serviced at another time, or never serviced. Overdue equipment is shown too.
- Choose an office on the Reports page to list its equipment, with each unit's custodian, status, last service and next due date.
- Reports also shows the maintenance coming up in the next 30, 60 or 90 days or until a date you pick, the longest overdue equipment, and how the work done compares with the period before.

### Changed

- Reports now uses exact dates instead of whole months, with quick choices for this month, this quarter, this year and the last 12 months. It opens on this quarter. Old links with months still work.
- The offices on the Reports page can be searched and sorted, and the PDF and Excel downloads include the new figures. With an office chosen, they also list its equipment.
- The dashboard is easier to read at a glance. It opens with the share of equipment on schedule beside the four counts, and overdue stands out in red. The most overdue equipment comes next, beside your open work and the next 7 days. The monthly chart compares this month with last month, and overdue equipment by office has bars.
- Reports is split into five tabs: Overview, By office, By equipment type, Due work and By technician. Your dates and filters stay as you move between them, and the PDF and Excel downloads still include everything.
- The Reports overview starts with equipment serviced, jobs finished, work finished on time and overdue equipment. Jobs finished and work finished on time are compared with the period before.
- Offices on the Reports page are listed least serviced first, and each office and equipment type has a bar showing how much of its equipment is serviced.

## 2026-12-23

### Added

- A bell in the header with your notices. Each morning at 7:00 you get one summary of your visits for today and tomorrow and any you missed. Administrators also see how much equipment is overdue and how many registrations IMS rejected. Days with nothing to report send nothing.
- A notice as soon as someone else assigns a visit to you or hands theirs over.
- Notices can also be emailed. This is off until `PMSS_MAIL_REMINDERS` is turned on, and it needs a mail server and a running queue worker. Notices are deleted after 90 days.
- A Problems page. It lists equipment whose last maintenance found something failed or in need of replacement, maintenance that is pending and why, equipment left unserviceable, and the parts used. Start a follow-up from the list. A problem drops off once a later maintenance finds the item in order. Each list can be downloaded as PDF or Excel.
- One button on each checklist page marks everything you haven't answered as in good order, so you only need to tap the exceptions. Answers you already gave don't change, and nothing is saved until you save.
- Print a sheet for a planned visit, with the property number, serial number, room and custodian of each piece of equipment and a box to tick. The assigned technician and administrators can print it.
- A Records page that lists every maintenance. Search it, and filter by date, status, kind, office, equipment type and technician. Download the list as PDF or Excel.
- A Reports page for a month or up to 12 months. It shows how much scheduled maintenance was due, done on time, done late, not done and still to come, with the completion rate, by office, equipment type and technician. Download it as PDF or Excel.
- A Users page for administrators. Add people, change their name, email, position and administrator access, and give them a temporary password. Search and filter by role and status, and see how many open visits and unfinished maintenance each person has.
- Deactivate an account when someone leaves. They can no longer sign in, but their past records keep their name. If they have open visits, you choose who takes them over. You can reactivate the account later. There is always at least one active administrator.

### Changed

- Lists now show 10 rows a page. Equipment types, IMS item mapping, Checklists, Document settings and the report tables by office, type and technician now have pages too. Totals and downloads still cover everything.
- Changing a password now signs that account out everywhere else.
- Only active people can be chosen as the technician of a visit.
- The web address of the site now opens the dashboard, or the login page when you are signed out, instead of a placeholder page.
- The Equipment types page shows how often each type is really serviced. This comes from its active checklist; the type's own default is used only while it has none. No due dates changed.
- GitHub no longer counts the generated knowledge graph files in the project's language stats. Nothing changes in the app.

### Fixed

- The Equipment types page counts all equipment of each type. It used to show 0 for equipment that got its type from the IMS item mapping.
- Refreshing from the inventory system now reads every page of a long list correctly, so changes are not missed and equipment the inventory system no longer lists becomes read-only.
- On narrow phones, long labels in table cards, such as "Open maintenance", no longer overlap the next row or get cut off by the button below.

### Removed

- The "Delete account" button on the Profile page. Deleting an account could also delete the visits planned for it.
