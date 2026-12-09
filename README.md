Weekly planner Version 1.0.1
========================================

This version is a Persian weekly programming program with PHP, HTML, CSS and JavaScript.
The program information is stored in the JSON file and does not need MySQL or another database to run.

Features of version 1
----------------
- Summary dashboard with statistics of total tasks, done, remaining and percentage of progress
- Weekly solar schedule starting from Saturday and ending on Friday
- Moving between the previous and next week and returning to the current week
- Add, edit, delete and complete tasks
- Determining the goal, description, day of the week, time, category and priority for each task
- Color and manageable categories
- Weekly repetition of tasks and copies of previous week's tasks
- Move things by dragging and dropping
- Closing days, searching and filtering tasks
- Management of members and designation of the person in charge (the role of manager and member)
- Restricting members' access to their own work
- Independent charts in the charts.php page with four statistical views
- Quick weekly report, password change, light/dark skin and Farsi/English language
- Daily automatic backup and web app installation (PWA)
- Titles with Lalezar font and texts with Vazirmatn font; Fonts are locally included with the project

Setup with WAMP (Windows)
---------------------------
1. Extract the ZIP file.
2. Place the project folder in the following path: 
C:\wamp64\www\weekly-planner
3. Start the Apache service in WAMP.
4. Open in browser: 
http://localhost/weekly-planner/

Setup with XAMPP
-------------------
1. Place the project folder in the following path: 
C:\xampp\htdocs\weekly-planner
2. Start Apache.
3. Open the following address: 
http://localhost/weekly-planner/

Requirements
-----------
- PHP version 7.1 or higher
- Apache or PHP compatible web server
- The data folder must be writable for PHP.
- There is no need for a database to store information.
- Fonts and Chart.js are inside the project; No CDN required for basic functionality.

Initial entry
----------
Upon fresh installation, the program automatically creates three sample accounts:

Administrator: username admin The initial code is 1111
Example member: username sara | The initial password is 2222
Example member: username reza | The initial password is 3333

This information is for initial login and testing purposes only. After logging in, change the admin password from the "Change password" section.
User password is stored in JSON file in hashed form. New members are added by the administrator from the "Members and Users" section.

Storage and backup
------------------------
- The main data file: data/planner.json (created in the first API execution)
- Daily backups: data/backups/
- The last seven backups are kept.
- data folder is protected by Apache access rule; Do not open the JSON file directly from the browser.
- To transfer data to another server, transfer the entire project folder along with data and keep write access to the data folder.

Structure of important files
-------------------
index.php dashboard and weekly board
charts.php independent charts page
landing.php program introduction page
login.php Login page
api.php API and JSON storage
sw.js service worker in the root of the program
assets/css/style.css The main style of the program
assets/css/charts.css Chart page style
assets/js/app.js dashboard and board logic
assets/js/charts.js Charts logic
assets/js/i18n.js Farsi and English translation
data/ data and backups

Changes in version 1
--------------
- Modifying the structure of the top bar of the dashboard and returning the Lalezar font to the titles
- Enhanced JSON file writing with file locking, write error control and backup under lock
- Avoid replacing the late answer of the previous week in case of fast switching between weeks
- Setting server timezone to Asia/Tehran for date and week demarcation
- Transferring analytical charts to the charts.php independent page
- Adding direct paths from the charts page to the dashboard sections
- Modifying the scope of the service worker to control the root pages and update the cache version

Release note
--------------
This package is only local version 1.0.0. No changes have been made to GitHub.
