# University Thesis Management System (UTMS)

**Course:** Web Application Development – PHP & MySQL · **Class:** CA23s

A PHP 8.1+ / MySQL thesis workflow application with student, supervisor and administrator roles.

## Requirements
- XAMPP (Apache + MySQL) or equivalent
- PHP 8.1+ with `mysqli` enabled
- MySQL 5.7+ / MariaDB 10.4+

## Installation (XAMPP)
1. Extract the `thesis-system` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL.
3. Open phpMyAdmin and import `database.sql`.
4. Import `seed.sql` once to create the default admin and public pages.
5. If you already imported an earlier version of the database, import `upgrade.sql` once instead of recreating the database. This adds notifications and defense-file support.
6. Open `http://localhost/thesis-system/`.

Database settings are in `config/database.php` (default XAMPP settings: `root`, blank password). If the folder is renamed, update the `/thesis-system` base paths in `includes/bootstrap.php`, `includes/layout.php`, and `README.md`.

## Default administrator
- Username: `admin`
- Password: `Admin@12345`

Change the password after first login. The seed password is stored as a PHP password hash.

## Main workflow
1. Students register and create a group of four (the leader plus three members).
2. The administrator reviews and approves the group from **Theses**.
3. Once the group is approved, the leader submits a topic proposal. Rejected proposals can be revised and resubmitted.
4. Administrators receive an in-app notification and approve/reject proposals with feedback. The assigned supervisor can add a separate comment.
5. The administrator assigns a supervisor from **Edit Thesis**. Group members and supervisors receive notifications.
6. Students upload thesis versions; supervisors review them and provide comments or request revisions.
7. Students can upload defense files. Administrators record defense date, result and remarks.
8. Reports and dashboard summaries read live database records.

## Roles
- **Admin:** users, thesis groups, group members, supervisor assignment, topic decisions, defense results, announcements, reports.
- **Supervisor:** assigned groups, proposal comments, thesis review and defense file access.
- **Student:** group creation, topic proposal, thesis and defense uploads, feedback and notifications.

## Security / project notes
- Passwords use `password_hash()` / `password_verify()`; SQL data access uses prepared statements.
- Sessions, remember-me tokens, CSRF tokens, role checks and a five-minute inactivity timeout are implemented.
- Uploaded documents are stored under `uploads/theses/` with generated filenames and downloaded through an access-controlled PHP endpoint.
- Upload limit: thesis documents 10 MB; defense files 20 MB. Allowed formats: PDF/DOCX and PDF/PPTX/DOCX respectively.
- Before submission, test the project on the instructor's target PHP/MySQL environment and add the actual group member names below.

## Group members
- Add group member names here.
