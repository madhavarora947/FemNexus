FeMnexus - Infrastructure Assessment reporting update

WHAT THIS UPDATE DOES
- Extends the existing Report an Issue form with infrastructure categories:
  street lighting, CCTV, footpaths, and public spaces.
- Keeps reports unverified when submitted.
- Adds an Infrastructure Assessment panel that counts only verified/resolved
  infrastructure reports, grouped by category and distinct reported location.
- Shows Insufficient verified data when there are no eligible reports.
- Does not invent infrastructure inventories or treat missing reports as proof
  that an area is safe.

FILES TO COPY (merge into the existing project; do not replace the whole folder)
1. index.php -> C:\xampp\htdocs\SafeRoute\index.php
2. api\reports.php -> C:\xampp\htdocs\SafeRoute\api\reports.php
3. api\infrastructure_analysis.php -> C:\xampp\htdocs\SafeRoute\api\infrastructure_analysis.php
4. assets\js\app.js -> C:\xampp\htdocs\SafeRoute\assets\js\app.js
5. assets\css\style.css -> C:\xampp\htdocs\SafeRoute\assets\css\style.css
6. database\infrastructure_assessment_migration.sql (run once in phpMyAdmin)

DATABASE MIGRATION
- Open http://localhost/phpmyadmin
- Select the saferoute database, then open the SQL tab.
- Paste/run the contents of database\infrastructure_assessment_migration.sql.
- This only extends the hazard_type enum; it does not delete existing reports.
- Do not import the complete saferoute.sql over your existing database.

HOW ADMIN VERIFICATION WORKS IN THIS VERSION
There is no admin verification screen in the supplied project snapshot. For
this demonstration build, an authorised administrator can review a report in
phpMyAdmin and change its status manually. Example:

UPDATE hazard_reports SET status='verified' WHERE id=REPORT_ID;

To mark it resolved:
UPDATE hazard_reports SET status='resolved' WHERE id=REPORT_ID;

To reject it:
UPDATE hazard_reports SET status='rejected' WHERE id=REPORT_ID;

Only verified and resolved infrastructure reports appear in the analysis.
Pending/unverified/rejected reports are excluded. Never mark a report verified
without checking it. Use the actual numeric report ID from the table.

TEST
1. Start Apache and MySQL in XAMPP.
2. Open http://localhost/SafeRoute/index.php and go to Report an issue.
3. Submit a test report with category Streetlight not working / poor lighting.
4. Confirm it appears as unverified in Recent community reports.
5. Confirm Infrastructure Assessment says Insufficient verified data.
6. In phpMyAdmin, review the test row and set its status to verified.
7. Refresh Infrastructure Assessment; the verified count/category should update.

LIMITATIONS
- This is community-reported evidence, not a full infrastructure inventory.
- No automatic verification, photo upload, geotagging, or route-score integration
  is added in this patch.
- Existing risk scoring is intentionally unchanged. Unverified submissions do
  not change route scores.
