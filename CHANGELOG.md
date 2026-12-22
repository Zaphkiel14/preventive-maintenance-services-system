# Changelog

## Unreleased

### Added

- Date and date-time pickers, a confirmation dialog, an unsaved-changes warning and tables that stack into cards on phones, ready for the maintenance screens.
- Searchable and multi-select pickers, charts, loading placeholders, breadcrumbs, a light/dark switch and PDF / Excel table exports, ready to use on new screens.

- A header on every page with breadcrumbs, a light/dark switch and your user menu. On phones it shows the page name instead of the breadcrumbs.
- A notice when you go offline, and a "Skip to main content" link for keyboard users.
- The maintenance data foundation, which no screens use yet. It covers equipment types (desktop, laptop, printer, server, network switch, router, UPS, scanner, projector), ICT devices (from the inventory system, or recorded locally when they exist only on paper), per-type checklists, maintenance logs and the actions taken. An hourly sync pulls ICT equipment from the inventory system once it is connected.
- A new Maintenance setup menu with three screens, for administrators only. Equipment types lets you add, edit and turn off types. IMS item mapping shows each ICT item from the inventory system, flags the ones that still need a type, and has a Sync now button. Checklists lets you build a checklist for each type. Once maintenance has been logged against a checklist, any change saves a new version, so past records keep the checklist they were done with.
- A Devices screen. Find any ICT equipment by property number, serial, brand, model or custodian, and filter by type, location, source or status (overdue dates are marked). Each device has a page with its details, maintenance history and equipment type. You can also record equipment that isn't in the inventory system yet: PMSS warns you when the serial is already recorded and refuses a property number that's already in use.
- Maintenance logging. Start a log from a device's page, work through its checklist on a phone or computer (large, coloured pass/fail and yes/no buttons that clearly show your answer, plus readings and notes), record the actions taken and the condition afterwards, and save it as a draft or complete it. Completing a log sets the device's next due date from the checklist's frequency. Completed logs can't be changed.
- Equipment that exists only on paper is now sent to the inventory system for registration automatically (every 15 minutes). The device page shows its progress and, if the inventory system rejects it, the reason and a Resubmit button. Once the inventory system finalizes the record, the device gets its property number and keeps its maintenance history.

### Changed

- The first administrator account now comes from the `ADMIN_NAME`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` settings, the same way as the inventory system. In production, seeding stops if the email or password is missing.
- The login, forgot password, reset password and confirm password pages now use a card design with the hospital logo and app name, matching the inventory system.
- The sidebar now matches the inventory system. It can collapse to icons, and Configurations sits at the bottom (Profile, Security and Appearance for now).
- Muted text, badges and error messages are easier to read in light and dark mode.
- New look: emerald accent colour.
- Breadcrumbs on device, checklist and maintenance log pages now show the real name of the page.
