# SafeRoute login/signup security update

## Install into the existing project
1. Back up `C:\xampp\htdocs\SafeRoute` first (copy the folder to `SafeRoute_backup`).
2. Extract this update ZIP.
3. Copy `login.php`, `signup.php`, `account.php`, `logout.php` into `C:\xampp\htdocs\SafeRoute\`.
4. Copy `includes` and `assets\css\auth.css` into the same project, preserving folder structure.
5. Import `database\auth_setup.sql` in phpMyAdmin. The script selects the `saferoute` database and creates a `users` table; it does not delete existing data.
6. Open `http://localhost/SafeRoute/signup.php`, create a test account, then verify the account page. Log out and test login at `http://localhost/SafeRoute/login.php`.

## Security included
- `password_hash()` / `password_verify()` (passwords are never stored as plain text).
- Prepared SQL statements.
- Server-side input validation and unique email constraint.
- CSRF tokens on signup/login/logout forms.
- Session ID regeneration after login/signup; HttpOnly and SameSite=Lax session cookies.
- Public signup can only create role `user`; it cannot create admins.
- Basic per-session login failure cooldown.
- Output escaping for values rendered into HTML.

## Important next work
- Add Login/Sign up links to the existing home-page navigation manually or use the supplied updated index.php if provided separately.
- Connect reports to authenticated users only if desired; emergency use should stay available without login.
- Add proper server-wide rate limiting, email verification, password reset, HTTPS, audit logs, and security testing before public deployment.
- This is a local-development starter, not a production security certification.
