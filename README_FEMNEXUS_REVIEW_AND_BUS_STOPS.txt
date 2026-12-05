FeMnexus update: website reviews and broader bus-stop lookup

1) Website review box
- The homepage now includes five smile ratings and a short optional message (up to 300 characters).
- Submissions are stored in the MySQL table website_reviews.
- For an existing database, open phpMyAdmin, select the saferoute database, choose Import, and import:
  database/femnexus_website_review_migration.sql
- For a fresh installation, database/saferoute.sql also creates the table.

2) Bus stops
- The previous slower, broader Overpass method has been restored.
- It searches bus-stop nodes AND bus-platform nodes/ways inside the selected route bounding box.
- Results are cached for 10 minutes; up to three Overpass servers are tried in sequence.
- It may take longer than the narrow sampled-route search. It does not use .htaccess.
- PHP must allow outbound HTTPS requests. cURL is preferred; PHP streams are used as fallback.

3) Deployment
- Keep the project folder named FeMnexus if desired; the existing MySQL database name remains saferoute to preserve the current configuration.
- Copy the folder into C:\xampp\htdocs\FeMnexus and open http://localhost/FeMnexus/.
- Ensure api/ and cache/ can be written by PHP. The cache folder is created automatically when the first bus-stop request runs.
- No .htaccess file is required by these changes.
