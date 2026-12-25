# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](https://semver.org/).

Guide:
- version 5.x.x security update / OPAC Separated
- version 4.x.x PHP 8.3.xx supported
- version 3.x.x above PHP 8.0.xx supported
- version 2.x.x below PHP 7.4.26 supported
- Date format: YYYY-MM-DD

## [unreleased] 2026-12-24

### OPAC Visibility Flag — Legacy Behavior

The original `biblio.opac_flg` implementation was found to be unreliable. The cataloging interface appeared to provide a visibility toggle,  ut database inspection showed that all existing bibliographic records had `opac_flg = 'N'`, regardless of the intended setting.

### Root cause of the unreliability (3 stacked bugs)

| # | Bug | Effect |
|---|---|---|
| 1 | **Field-name mismatch** — the form posted `opacFlg`, but `biblioChange.php` read `$_POST["opac_flg"]` | `isset()` always false → every record saved as `'N'` |
| 2 | **Wrong jQuery API** — `$('#opacFlg').val(hdr.opac_flg)` sets the *value attribute*, not the checked state | the edit form never showed the stored value |
| 3 | **Column default was `''`** (`CHAR(1) NOT NULL DEFAULT ''`) | new rows had neither `'Y'` nor `'N'` |

**UI restored** (`catalog/itemEditorForm.php`)
- "Show in OPAC" row is back, `rowspan` restored to 3.
- Uses a hidden sentinel `<input type="hidden" name="opacFlg" value="N">` **before** the checkbox, so an unchecked box still submits `'N'` (PHP keeps the last value). Checked by default.

**JS** — `itemEditorJs.php` now uses `prop('checked', hdr.opac_flg === 'Y')`; `newItemJs.php` checks it by default for new items.

**Importers** — `importMarcForms.php` / `importCsvForms.php` select + CSV `showO` heading row restored; `importMarcJs.php` and `importCsvJs.php` restored (`getOpacFlg`, `opac?`/`showO` mapping).

**Server-side**
- `biblioChange.php`: accepts `opacFlg` **or** `opac_flg` (CSV posts `true`/`false`), keeps the stored value on edit if nothing posted, defaults to `'Y'` for new records.
- `catalogServer.php` `updateBiblio`: `'opac_flg' => (($_POST['opacFlg'] ?? 'N') === 'Y') ? 'Y' : 'N'`.
- `importServer.php`: defaults to `'Y'`.

**⚠️ Standalone OPAC reader was inverted** — `new_opac/opac.php` filtered `opac_flg = 'N'`. Since `'Y'` is now the canonical "visible" value, I flipped all 5 filters to `= 'Y'` (the README already documented `'Y'`).

**Migrations** (run via `admin/migration_process.php`)
- `Fix_biblio_opac_flg_default_and_values` → `ALTER TABLE biblio MODIFY opac_flg CHAR(1) NOT NULL DEFAULT 'Y'`
- `Make_legacy_biblios_visible_in_opac` → sets existing `NULL`/`''`/`'N'` rows back to `'Y'` so nothing disappears from the OPAC.

The public catalog interface (OPAC) is sanitized from the project. Please refer to the Burauenbiblio OPAC Repository (coming soon).
**Responsible disclosure of an User/Admin Authorization Vulnerability Report** by Security Researcher Bruno Coelho Moraes (More details soon..)

## [v5.0.8] 2026-12-22

**Note:** The public catalog interface (OPAC) is being separated into an independent project.

## Security and Application Improvements

Security and maintainability are ongoing priorities in the modernization of BurauenBiblio.

Recent development work includes improvements to application-level security and the handling of sensitive configuration and user data.

### Database Security

- Improved SQL query handling and SQL injection mitigation.
- Greater use of parameterized database operations.
- Improved handling of database inputs and application requests.

### Authentication and Password Handling

- Improved password hashing and authentication-related handling.
- Continued attention to secure credential management and application access.

### Environment-Based Configuration

- Support for environment variables to separate application configuration from source code.
- Reduced reliance on hardcoded operational settings.
- Improved separation of development and production configurations.

### Centralized Photo Storage

Photo storage paths are centralized through the `OBIB_UPLOAD_DIR` global configuration constant.

This provides a consistent location for uploaded bibliographic images and allows the storage directory to be configured independently of application code.

### Photo Cache Management and Response Handling

Improvements to the bibliographic photo workflow include:

- Timestamp-based cache-busting filenames using the original filename and Unix timestamp.
- Improved thumbnail response handling after adding or updating photos.
- Better consistency between updated image files and their corresponding thumbnail references.
- Backward compatibility considerations for existing photo records.

An earlier issue involving the photo upload and update workflow was also corrected.

In `catalog/catalogServer.php`, the `addNewPhoto` and `updatePhoto` operations previously emitted an additional JSON response from a deletion operation before returning the actual image data. This resulted in malformed JSON responses and inconsistent frontend behavior.

The response handling was corrected to return the expected image data in a valid JSON response.

### Improved language support and translate keys (trans.php, marc.php)

### Maintenance & Security Improvements

- CSRF (Cross-Site Request Forgery) protection.
- Refactored database operations to support PDO prepared statements, improving SQL injection protection.
- Improved member record handling, including Student/Faculty ID (`qrcode`) support and legacy barcode compatibility.
- Fixed PHP 8.2+ dynamic property deprecation warnings in `Members`, `Bookings`, and `OBErr` classes.
- Improved compatibility and stability of member management, circulation, reservations, and administrative operations.
- Conducted functional testing of patron and staff management, borrowing, returning, and reservations.

### Moving away from MD5 password storage toward PHP's native password hashing mechanism.

### MARC display enhancement

- MARC display enhancement: Bibliographic detail views now display all configured material fields, including fields without cataloged values. This improves cataloging completeness monitoring while preserving the integrity of existing bibliographic records.

### MARC21 Subject Field Configuration Correction

Corrected the subject-related MARC with the intended field mappings:

- Replaced `650$b` with `600$a` Personal name.
- Replaced `650$c` with `610$a` Corporate name or jurisdiction name as entry element.
- Replaced `650$d` and `651$a` Geographic name.

```
650$a 	Topical term or geographic name as entry element 	
600$a 	Personal name 	
610$a 	Corporate name or jurisdiction name as entry element 	
651$a 	Geographic name
```

Existing bibliographic records should be reviewed before applying any legacy data migration.
See the updated seed: sql/burauenbib_sample_clean.sql

### Restored Language Support
- Supported: Bahasa Indonesia
- Updated MARC records to include Bahasa Indonesia language pack.

*note: Removed other existing language - these will be gradually restored back, compatible with the base english language.

### Added SRU Integration and Online Catalog Improvements
- **Generic Library SRU integration** – Added support for searching a generic library catalogue through its SRU endpoint using MARCXML records.
- **Provider-based SRU configuration** – Introduced `./catalog/config/sru_providers.php` to manage assorted SRU providers independently, including endpoints, SRU versions, record schemas, CQL indexes, relations, and request settings. (Current SRU endpoints included are few commonly available and public online).
- **Multiple SRU providers** – Added support for configuring multiple SRU repositories separate from the existing Z39.50 hosts.
- **SRU MARCXML parser** – Added record parsing and normalization to map retrieved MARCXML records into BurauenBiblio's existing cataloging fields.
- **Online Hosts ID column** – Added the database host ID to the Online Hosts administration list, making it easier to associate database entries with their corresponding SRU provider configurations.

### Improved
- **Per-host search protocol selection** – Online catalog searches now determine whether to use Z39.50 or SRU based on each host's configured service, allowing both protocols to coexist.
- **SRU query generation** – Added provider-specific CQL index and relation mapping for translating catalog search criteria into SRU queries.
- **Search request handling** – Implemented cURL-based SRU requests with configurable timeouts, result limits, and MARCXML response handling.
- **YAZ/Z39.50 compatibility** – Improved the existing YAZ search handling to preserve its functionality alongside the new SRU implementation.
- **Online Hosts administration** – Added an SRU configuration notice and made YAZ-specific fields read-only when an SRU service is selected.

- update: burauenbib_sample_clean.sql with cleaned/tested z39.50 host list.
- Updated english translation keys to support other languages.
- Update: z39.50 UI retrieved result / english translation keys.

## [4.8.8] 2026-10-27
- i missed a few updates from my prototype folder, i just copied the entire thing so i don't miss any changes (specifically ./admin/edit_collection.php and more.)

## [4.4.8] 2026-10-25
- Updated Yaz z39.50 setup to work, instead of bypassing the request to SRU (http/xml) query. (Requires PHP Yaz 1.2.4 to work, see: How to install yaz into Burauenbiblio container.md).

## [4.1.8] 2026-10-24

- PHP Files and dependencies updated:
defs/_php_example.php, defs/MemberSearch.php, defs/biblio_cart.php, reports/reportSrvr.php
reports/run_report.php, reports/reportJs.php, classes/Queryi.php
classes/DbCore.php
model/Settings.php
locale/en/metadata.php (including other language)
classes/DBTable.php
model/Members.php
model/Copies.php
classes/Marc.php
model/Biblios.php
model/Collections.php
model/Bookings.php
classes/Links.php
classes/ReportDisplay.php
classes/Iter.php
classes/Rpt.php
catalog/class/Qtest.php
model/ReportDisplays.php
classes/Calendar.php

- Fixed: MARC Import .mkc no response when import.
- Fixed: z39.50 previous search still appear. An infinite loop stuck, when host does not respond.

- Extended print qr feature to include patrons i.e. faculty or student. This will allow print qr code if present according to their school ID number or faculty number.
- Updated: migrate_old_db.php to include timezone feature and QR code feature. This will allow old db to adopt new features.
- Added on Member: QR code column, design to utilize student ID number (and faculty ID number) into the search query instead of forcing to use autogenerated library ID number. 
- Fixed rendering of result for members to include QR code column.
- Fixed: Member name search, using lastname instead of firstname in search query (Does not match with the label.)
- Fixed: Pagination for member search.
- Added pagination feature: Monthly (per program) attendance for analytics. Also, pagination feature for missing thumbnails (under cataloging services).
- Added a working timezone setup: This will support OPAC setup with other countries with having a different timezone setup. 
- New feature: Added a DDC holdings summary by copyrighted year. This include the number of titles (count) versus their publication year (i.e. Titles copyrighted within 5 year and 10 year, curreent year as reference). Useful for identifying library collection with respect to its DDC areas within the specified year-range.
- New feature: Added a dropdown selection for Card Catalog print. Now supports Title cards and Author cards in generating pdf layouts (pdf layouts improved).
- New feature: Added 'Missing Books' report. This feature allows to edit copy properties (description entry) with a unique 'ITEM-IS-MISSING' tag, all barcode copies with the tag of 'ITEM-IS-MISSING' under its description will be listed in the 'missing books' report. 
- New feature: Added 'Missing Books' export to json for other purpose/audit.
- Fixed: Admin Site Form 'not saving and no response' bug.
- Fixed: Error: Server error: parsererror on several forms: Staff Form (Add new staff), Member Types, Media Types, Biblio Copy Fields, show correct response when add or delete records.
- Improved Tagged Items: Added bibliographic, No more manually copying the BibID and pasting it into the search form, one click from the tagged cart straight to the full record. 
- Improved Bookings/Reservation Menu: Link to the patron's borrowing info are dynamically included to avoid manually navigating the members form menu.
- Added new feature: collection management (Collection), consolidated into a full admin CRUD for new collection (i.e. Thesis, Journal Papers.. etc) and existing collection (policies and settings).
- Refactor for PHP 8.3 support and preparation, bugfix (BiblioImages.php, Bookings.php, Holds.php, Members.php, Collections.php)
- Added animated search emoji magnifying lens by [Google Emoji](https://googlefonts.github.io/noto-emoji-animation/documentation) [CC by 4.0](https://creativecommons.org/licenses/by/4.0/legalcode)  desaturated/resized to 36px.
- Fixed infinite spinner bug during empty catalog search result.
- Fixed response for ongoing search query (spinner), and correct response if no results found.
- Begin refactor base code to support PHP 8.3, sanitized redundant and uninitialized function, updated deprecated syntax (7 files).
- Added new feature in Top30 in-house book activity (JSON Export): A year-month JSON export for list of books (Title, Author, ISBN, checkout count) actively used (but not borrowed) within library premise.
- Added new feature in Top30 borrowed book (checked out) (JSON Export): A year-month JSON export for list of books (Title, Author, ISBN, checkout count) actively borrowed outside library premise.
- Added new analytics feature: Collection Growth Analytics. It tracks weekly growth of bibliographic records and copies and present it using interactive Chart.js graphs.
- Added: TECHNICAL_NOTE.md for research/zenodo related updates.
- Added: New feature 'Export complete collection list with DDC with auto-generated 3 level interpretation', allowing export of collection into .json or .csv format.

## [3.36.0] 2026-05-23
- Improved: overdue report, includes classification details of borrower i.e. faculty, student or other types.

## [3.35.0] 2026-04-25
- Updated: QR code support 16 set of QR instead of 8.
- Fixed model/Copies.php: input contains a single quote (like in book titles) on the description entry, and the code is not escaping it properly. Happens on both Add New biblio copy and Update biblio copy.

## [3.32.8] 2026-02-07
- Added: QR code printing feature for barcoding books. (See README.md for details)
- Added: phpqrcode – QR code generation (LGPL) libraries.
- Updated: QR styling in preparation for QR code printing support.

## [3.28.5] 2026-01-31
- Added: PWA (Progressive Web App) Styling using dark green theme.
- Refactor: circulation node booking/reservation. Additional column *Member Type* on booking results.
- Refactor: circulation node booking/reservation. Use class setup instead of using rpt.
- Circulation node booking: date requested column for booking patrons.
- Fixed: tag/untag status getting stuck is now fixed. It happens when another search query was made.
- Updated Tagged Item results to include column 'Call Number', together with BibId, Title, Author.
- Refactored SQL command using MARC tags logic instead of 'fields+x' setup.
- Updated Tagged Item feature to use class/autoloader setup instead of rpt.
- Updated welcome page with OPAC button on top left.
- Updated CSS styling for OPAC, biblio photo displayed at center. Leftmost list item column set @ 200px.
- Updated CSS styling for OPAC and Staff Navigation Menu. Improved display and readability.
- Updated responsiveness for mobile and tablet (OPAC viewing).

## [3.25.4] 2026-01-22
- Critical Fixed: Delete photo thumbnail confirmation keeps reappearing even after 'cancel' or 'ok'.
- bugfix: catalog/itemDisplayJs.php, bs.srchType = 'phrase' typo.

## [3.25.2] 2026-01-21
- Critical bugfix: This line is always evaluating as “true”: if (idis.copys), can't delete biblio records.
- New UI for user/staff login.
- Minor fix: nav-bar link set to 'open link in new tab'.

## [3.25.0] 2026-01-18
- New UI for Admin -> Collections (Removed complexity from reports, Used Class-Object Autoloader setup)
- New UI for Admin -> Collections (Removed unneeded info i.e. distributed, default)
- New UI added logincheck redirect.
- Used tiny amount of JS for UI experience (Getting previous result from collections instead of re-typing.)
- Improved UI for mobile devices (gutendex ebook search)
- Improved UI for mobile devices (DOI search)
- Improved UI Admin -> Library Settings (Simplified setup)

## [3.24.1] 2026-01-08
### Changed
- Improved UI for mobile devices (OPAC and staff login)
- Updated loginform.php element id for css updates especially mobile devices
- modified COPYRIGHT.md css mobile/tablet responsive
- typo: burauenbib_sample_clean.sql is the correct but used .php

## [3.24.0] 2026-01-06
### Changed
- Critical Bugfix: Refactor code in OPAC mode: Hide borrower's name in public, just display 'Out' instead when in OPAC mode. 

## [3.23.8]  2025-12-20
### Added 
- New feature: Added Gutendex search API into OPAC Search mode to allow e-book search and download on free/public domain Project Gutenberg server.

### Fixed
- "Warning: session_cache_limiter(): Session cache limiter cannot be changed after headers have already been sent in /var/www/html/shared/common.php on line 46 Warning: ini_set(): Session ini settings cannot be changed after headers have already been sent in /var/www/html/shared/common.php on line 150 Warning: session_start(): Session cannot be started after headers have already been sent in /var/www/html/shared/common.php on line 152 Warning: Cannot modify header information - headers already sent by (output started at /var/www/html/admin/noauth.php:1) in /var/www/html/shared/logincheck.php on line 32"
- "Typo: catalog/srchForms.php line 214, missing closing bracket on tag."

### Changed
- Refactor: "Fixed Warning: session_cache_limiter(): Session cache limiter cannot be changed after headers have already been sent in /var/www/html/shared/common.php on line 46 Warning: ini_set(): Session ini settings cannot be changed after headers have already been sent in /var/www/html/shared/common.php on line 150 Warning: session_start(): Session cannot be started after headers have already been sent in /var/www/html/shared/common.php on line 152 Warning: Cannot modify header information - headers already sent by (output started at /var/www/html/admin/noauth.php:1) in /var/www/html/shared/logincheck.php on line 32"

## [3.22.6]  2025-09-29
### Fixed
- Fixed: Removed classes/Queryi.php reads/writes in a pseudo 'lock/unlock' system. Use InnoDB to handle locking internally via row locking vs MyISAM. All existing tables are now InnodDB which render the old system obsolete.
- Fixed: Warning: Array to string conversion in /var/www/html/classes/Queryi.php on line 258
- Fixed: model/Calendars.php Uncaught ArgumentCountError: func_get_args() expects exactly 0 arguments, 1 given
- Fixed: Warning Undefined variable $barcode on classes/Copy.php when barcode entered on check_in is not on list.

## [3.22.3] - 2025-09-26
### Added 
- New feature: Database Migration Manager, utility to safely migrate old Openbiblio 1.0 database. (Please make a backup before attempt)

### Changed
- Update Daily Tally to include 'Show most recently added books' on reshelving process.
- Refactor: Attendance chart improved instead of using a separate file courses.txt
- Refactor: Attendance form improved to use table inside database instead of courses.txt
- Update: Attendance form can edit/change courses.
- Update: Migration process for old db to new db include add table courses.
- Refactor: Attendance form and Attendance Chart to use classes and class autoloader.
- Refactor: ConnectDB use only dbParams.php instead
- Refactor: Create DDC table and all DDC instruction level I,II,III use class and autoloader setup.
- Refactor: DDC# Chart, all DDC instruction use class and autoloader setup.
- Update: sql engine set to InnoDB. ACID-compliant, crash recovery and row-level locking.
- Refactor: Database Migration Manager use class and autoloader setup.
- Refactor: Find/Remove Orphaned bibIDs updated to use class and autoloader setup.
- Refactor: Card Catalog Print, updated to use class and autoloader setup.
- Refactor: Thumbnail Check, updated to use class and autoloader setup.
- Refactor: Daily Tally, updated to use class and autoloader setup.
- Refactor: Circulation Analytics, updated to use class and autoloader setup. 
- Refactor: Todo-list, updated to use class and autoloader setup. 

### Fixed
- Fixed: Undefined variable $errs when deleting 'custom copy fields'.
- Fixed: sql set CURRENT_TIMESTAMP instead of special zero-date value.
- Fixed: Database Migration Manager with 'skip error' feature.

## [3.9.5] - 2025-08-30
### Added 
- New feature: Check and remove orphaned bibIds utility.
- New feature: Advanced Dewey Decimal Classification Mapping (Class, Division and Topic Mapping).
- Top 30 DDC Chart and Top 30 DDC table listing.
- New feature: DDC Create Table using basic ten main classes.
- New feature: DDC Chart from table with JSON export.
- DOI example and improved UI.

### Changed
- Restored DOI search into the OPAC setup.
- DOI search removed from Cataloging menu.
- Updated To-do List.
- Updated sql data.
- Set z39.50 default online setup to Dewey (DDC).

### Fixed
- n.a.

## [3.8.15] - 2025-08-16
### Added
- For new biblio records, book title is auto-copied into the copy description, no need to retype entire title.

### Changed
- Card catalog print extended to support 35 barcode copies (5 columns).
- Improved Print Card Catalog UI display with help info for MARC details.

### Fixed
- Error on Card catalog print negative number on too lengthy inputs.
- Fixed: Library Staff no longer need to retype the title into copy description field.

## [3.7.14] - 2025-08-14
### Added
- Added graph display for In-house Book Activity, span of one week.
- Added Export to JSON, In-house Book Activity data.
- Added In-House Book Activity Tracker to Identify high-interest books for future collection development.
- Table result for In-House Book Activity Tracker via Top 30.
- Added JSON export feature for Circulation record check-in and check-outs.
- Added 'Thumbnail check' in cataloging navigation, check missing thumbnail in biblio records.
- Added JSON export feature for Library Attenance record with student only selection.
- Exclude on bar graph both faculty and visitor on Update chart button, show only student attendees.
- Added 🐶🐕 'Guard doggy' security logic. 

### Changed
- Refactor: Print card catalog to use MARC tags instead of sequential subfield data.
- Changed attendance form UI and attendance chart UI with.
- Set default 'circ. export to JSON' value 'current month' and '12 months ago'.
- Improved both top 30 results to include Author and ISBN.

### Fixed
- Update: more locale definitions for other foreign language in future BurauenBiblio support.

## [3.6.2] - 2025-07-25
### Added
- chart.js - MIT license free for commercial/non-commercial use
- Analytics: Monthly circulation report with input range feature
- Analytics: Top 30 active books
- Analytics: Library attendance tracking with input range feature
- Added 'easy' feature change label / select list by editing courses.txt for attendance graphs

### Changed
- Updated navigation menu: Top 30 active books
- Updated navigation menu: Circ. Report
- Changed input Library Attendance and Monthly circ. report into dynamic setup.
- Changed navigation sidebar added new link for new features.
- updated sql database with graph/course fictional attendance data.

### Fixed
- Fixed result generated from Top 30 books.
- Fixed To-do list multiple clicks, added usleep and htmx hx-disabled-elt on todo actions.
- Fixed validation features for month span input on circ. report and attendance.

## [3.5.0] - 2025-07-09

### Added
- Full integration To-do list feature with mysql instead of using sqlite.
- Scalable Todo-list, allow concurrent due to mysql nature.

### Changed
- Changed sql structure to align with To-do list feature. Use this to support To-do list with mysql benefits.

### Fixed
- Fixed error on barcode check-in, happens when call a method insert() on a variable that's not supposed to be a string.
- Fixed no response bug on To-do list on consecutive action.

## [3.4.2] - 2025-07-08

### Added
- Added 'member type' column on member search result.

### Changed
- Added more emoji content on todo list UI.
- Improved UI for member search result.

### Fixed
- Fixed UI responsive for 'cataloging new items', after dropdown select, submit button is disabled.
- Fixed UI responsive for 'existing items', after dropdown select, submit button is disabled.
- Fixed: Can't use 'go back' button during 'add photo' setup on 'new items', under cataloging.

## [3.4.1] - 2025-07-06
### Added
- toggle delay when click 'add task' and use a spinner using HTMX.

### Changed
- Improved UI/UX on todo list menu.

### fixed
- fix can't delete button on todo list.

## [3.4.0] - 2025-07-05
### Added
- Added new feature 'Todo List', task collab with other library staff.
- Emoji list selection.
- Use htmx for todo_list.

### Changed
- Improved 'guard token' with other factors, use for htmx plus.

### Fixed
- Calendar response for 'Add Task'.

## [3.3.8] - 2025-07-05
### Added
- Added 'Guard token' for improved security, works best with htmx.
- Set a 10 second wait cycle period for invalid user/pass entries.
- Added a welcome landing page for both admin/staff upon success login.
- Use of Third-party jsCalendar for a future feature use.
- Front-end validation for required for add/update member fields, noted by *.

### Changed
- Improved help on members form, member types and collections menu.

### Fixed
- Correct message response for invalid username and pass, instead of nothing happened.

## [3.3.1] - 2025-06-25
### Added
- New stack using HTMX into card catalog error handling.
- Standalone help guide for checkout policy and due dates, under circulation/members.
- Pagination support (25 results per page) for 'Search Members' under 'Circulation'

### Changed
- simplified library settings.
- Updated due date logic, now included into booking table.
- Improved show date on checkouts menu.
- Improved show 'Searched' entry on member search.
- Refactored barcode search using equality instead of wildcard.
- Improved search speed i.e. LIKE '%digits' can't use indexes efficiently (from above).
- Checkout and booking barcode accept numeric inputs only, 13 digit.

### Fixed
- Error handling on bibID not found on card catalog print.
- Show 'cross_out.webp' overlay image on the closed calendar days in Calendar Menu.
- Compatible pagination of search members using original logic (doNameSearch) function.
- auto-barcode tested, barcode search fixed, no need to type the entire 13 digits, i.e. 0000000000007 just 7 

## [3.2.0] - 2025-06-20
### Added
- Correct overdue date based on calendar menu, which accurately considers holidays and weekends (as set on the Calendar),
- Added a loan allotment, under member types.
- Loan allotment can be changed dynamically.
- Current dates show on member checkout and welcome after staff successful login.

### Changed
- Reduce clutter on bookings menu list.
- overdue menu shows a list of overdue items.
- .sql file is updated, mbr_classify_dm increase max_fines value to 9999.99.
- .sql file is updated, mbr_classify_dm ADD loan_allotment, for a new feature.

### Fixed
- overdue menu gives out correct list of overdue items/patrons, tested on actual overdue records.
- 'Late rate fee' for overdue books working.
- 'Max fines' now work and halt borrow if fines are exceeded, depends on member type.
- loan allotment only accepts integer values max. 3 digits.

## [3.1.1] - 2025-06-07
### Added
- Total barcode count (Accession) in reports menu.
- Included burauenbib_sample_clean.sql as data sample.

### Changed
- Improved book barcode search entry, only 13 digits allowed, no text.
- Improved add new copy entry on barcode, only 13 digits allowed, no text.

### Fixed
- Admin Biblio Copy Fields, 'Add new' button fixed.
- Calendar UI fixed redundant calendars.
- OPAC load on startup warning.
- Fixed deprecated syntax / Undefined arrays.
- 'Update copy' error fixed, when changing field details.
- Fixed Tag/untagged items on OPAC, must not show.


## [3.1.0] - 2025-06-01
### Changed
- Check and set active on PHP 8.0.30
- Dropdown select menu on media type/collection.

### Fixed
- Deprecated issues and the card catalog print error on call number.


## [3.0.0] - 2025-05-31
### Added
- BurauenBiblio is now compatible with PHP 8.0.13

### Changed
- Refactor code / deprecated php syntax work-in-progress compatible with PHP 8.0
- Changed UI setup for some navigation and tabs.

### Fixed
- Fixed several deprecated/undefined errors for the stricter PHP 8.0.
- Print card catalog error.



## [2.3.0] - 2025-05-28
### Added
- App. Info tab feature. Shows PHP version, database, web server and system resources.
- 'Option to disable/enable 'Delete Button' according to assigned staff 'roles'.

### Changed
- Improve staff form user interface.

### Fixed
- 'Paste' or CTRL+V now works on cataloging. This has bothered me for ages!
- 'Existing items' return reponse in navigation menu.


---

## [2.2.1] - 2025-05-27
### Changed
- Replaced 'Toggle roles' checkbox with a select dropdown in the Staff Form.
- Refactored role logic for better maintainability.
- Minor UI tweaks on the staff settings form.

## [2.1.0] - 2025-05-26
### Added
- Member Transaction functionality with payment, charge, and credit modes.
- New module to manage library obligations and patron penalties.

## [2.0.2] - 2025-04-26
### Fixed
- Redirect bug when adding a new member (Page not found issue).

## [2.0.1] - 2025-05-25
### Fixed
- Corrected mislabeled 'Add list to cart' button. Use Tagged Items section.

## [2.0.0] - 2025-05-25
### Added
- Card Catalog Print: Generate print-friendly formats for offline archiving.
- Online Catalog Search: Resolved LoC (Library of Congress) z39.50/SRU integration.
- Tagged Items: Allow staff to mark biblios for review or correction.
- Reservations System: Patron-driven reservation request with staff approval.
- MARC Import Tool: Bulk add MARC entries with validation.

### Improvements
- Enhanced provincial and UAC address logic for patron registration.
- Refactored borrowing policy with customizable time limits.
- Search results now display bibid, accurate copy count, and better UI.

