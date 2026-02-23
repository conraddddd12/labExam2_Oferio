# Secure Student Management System - Installation Guide

## Quick Setup (5 Minutes)

### Step 1: Start XAMPP Services
1. Open XAMPP Control Panel
2. Click "Start" for **Apache** (web server)
3. Click "Start" for **MySQL** (database)
4. Wait for both to show "Running" status

### Step 2: Import Database
1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Click **"Import"** tab
3. Click **"Choose File"** and select `database.sql` from this project folder
4. Click **"Go"** button
5. You should see message: "Import successful"

### Step 3: Access the Application
1. Open your browser
2. Go to: http://localhost/infosec_labExam_oferio/
3. You will be redirected to login page

## Default Login Credentials

**Username:** admin  
**Password:** Admin@12345

## After First Login

Change the default admin password immediately:
1. Create a new admin account with a strong password
2. Delete the default admin account

---

## Database Structure Verification

After importing, verify in phpMyAdmin:

### Check Database
- Database name: `infosec_lab2` should be visible in left sidebar

### Check Tables
- Click `infosec_lab2` in left sidebar
- You should see two tables:
  - `users` (contains admin account)
  - `students` (initially empty)

### Check Admin User
1. Click `users` table
2. Click **"Browse"** tab
3. Verify one record exists with:
   - username: `admin`
   - password: (hashed value starting with `$2y$10$...`)
   - role: `admin`

---

## File Structure

```
infosec_labExam_oferio/
├── db.php                  # Database connection
├── auth_check.php          # Authentication functions
├── csrf.php                # CSRF protection
├── index.php               # Entry point (redirects)
├── login.php               # Login page
├── register.php            # Registration page
├── logout.php              # Logout handler
├── dashboard.php           # Main dashboard
├── add_student.php         # Add student form
├── edit_student.php        # Edit student form
├── delete_student.php      # Delete confirmation
├── style.css               # Styling
├── database.sql            # Database schema
├── README_SECURITY.txt     # Security documentation
└── INSTALLATION.md         # This file
```

---

## Troubleshooting

### Issue: "Connection failed" error

**Solution:**
1. Verify MySQL is running in XAMPP Control Panel
2. Check `db.php` database credentials:
   - DB_HOST = 'localhost'
   - DB_USER = 'root'
   - DB_PASS = '' (empty)
   - DB_NAME = 'secure_school'

### Issue: "Table doesn't exist" error

**Solution:**
1. Go to phpMyAdmin
2. Check if `infosec_lab2` database exists
3. If not, import `database.sql` again:
   - Click Import
   - Select database.sql file
   - Click Go

### Issue: Login with admin/Admin@12345 fails

**Solution:**
1. Go to phpMyAdmin
2. Click `infosec_lab2` database
3. Click `users` table
4. Click **"Browse"** to see records
5. If empty, you need to import database.sql again
6. If admin exists but password wrong, reinstall database

### Issue: Blank page or errors

**Solution:**
1. Check Apache is running in XAMPP
2. Verify file is in: `C:\xampp\htdocs\infosec_labExam_oferio\`
3. Check browser console (F12) for JavaScript errors
4. Check XAMPP Apache error log

---

## Testing the System

### Test 1: Login
1. Go to http://localhost/infosec_labExam_oferio/login.php
2. Enter username: `admin`
3. Enter password: `Admin@12345`
4. Click Login
5. **Expected:** Redirect to dashboard

### Test 2: Add Student
1. Click "Add New Student" button
2. Fill in form:
   - Name: "John Doe"
   - Email: "john@example.com"
   - Phone: "555-1234"
   - Address: "123 Main St"
3. Click "Add Student"
4. **Expected:** Student appears in dashboard table

### Test 3: Edit Student
1. Click "Edit" button for John Doe
2. Change name to "Jane Doe"
3. Click "Update Student"
4. **Expected:** Student name updated in table

### Test 4: Delete Student
1. Click "Delete" button for Jane Doe
2. Check confirmation checkbox
3. Click "Delete Student"
4. **Expected:** Student removed from table

### Test 5: Logout
1. Click "Logout" button
2. **Expected:** Redirect to login page

---

## Security Testing

### Test SQL Injection Protection
1. Go to login page
2. Username field, try entering: `' OR '1'='1`
3. **Expected:** "Invalid username or password" message
4. ✓ SQL Injection is blocked

### Test XSS Protection
1. Add a new student with name: `<script>alert('XSS')</script>`
2. View the dashboard
3. **Expected:** No alert popup, script tags visible as text
4. ✓ XSS is blocked

### Test CSRF Protection
1. Right-click on "Add Student" form, select "Inspect Element"
2. Find the hidden input with name="csrf_token"
3. Delete this input from the HTML
4. Try to submit the form
5. **Expected:** "Invalid request" error
6. ✓ CSRF is protected

### Test Authentication
1. Open a new private/incognito window
2. Try to access: http://localhost/infosec_labExam_oferio/dashboard.php
3. **Expected:** Redirect to login page
4. ✓ Authentication is enforced

---

## Configuration Changes

### Change Database Credentials
1. Open `db.php`
2. Modify these lines:
   ```php
   define('DB_HOST', 'localhost');      // Your host
   define('DB_USER', 'root');           // Your username
   define('DB_PASS', '');               // Your password
   define('DB_NAME', 'infosec_lab2');   // Your database name
   ```
3. Save file

### Enable User Registration
By default, anyone can register. This is configured in `register.php`.
To restrict registration to admin only, you would need to modify the registration page.

### Change Session Timeout
1. Open `auth_check.php`
2. Find this line: `define('SESSION_TIMEOUT', 1800);`
3. Change 1800 to your desired timeout in seconds (e.g., 3600 for 1 hour)
4. Save file

---

## Production Deployment

Before deploying to a live server:

1. **Security:**
   - Change default admin password
   - Update database credentials
   - Enable HTTPS
   - Disable error display
   - Set up proper logging

2. **Database:**
   - Use strong database password
   - Restrict database user privileges
   - Enable database backups
   - Test backup recovery

3. **Access Control:**
   - Limit IP addresses accessing admin functions
   - Set up firewall rules
   - Monitor access logs

4. **Maintenance:**
   - Set up automated backups
   - Monitor disk space
   - Update PHP and MySQL regularly
   - Run security audits quarterly

---

## Support Files

- `README_SECURITY.txt` - Complete security documentation
- `database.sql` - Database schema and initial data
- `INSTALLATION.md` - This file

For detailed security information, see `README_SECURITY.txt`

---

## Contact & Updates

For security issues or updates, refer to the security documentation
and maintain regular backups of your data.

**Last Updated:** February 2026  
**Version:** 1.0
