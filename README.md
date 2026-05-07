# Smart Admin Dashboard

Smart Admin Dashboard is a PHP + MySQL admin panel built for a school assignment and presentation. It demonstrates a clean role-based dashboard with CRUD modules, profile management, and secure authentication.

## Key Features
- Login and logout
- Admin and user dashboards
- Users CRUD (admin only)
- Students CRUD with search and pagination
- Products CRUD with search and pagination
- Profile management (name, email, avatar, password change)
- Password reset flow
- Responsive UI with Bootstrap 5

## Technologies Used
- PHP (native)
- MySQL
- PDO prepared statements
- Bootstrap 5
- Bootstrap Icons

## User Roles
- **Admin**: Full management access, including Users module and password resets
- **User**: Read-only access to Students and Products, profile management

## Security Features
- Password hashing with `password_hash()`
- Secure password verification with `password_verify()`
- CSRF protection on forms
- Role-based access control
- Session timeout (inactive users are logged out)
- Password reset tokens stored as hashes with expiry

## Folder Structure
```
smart_dashboard/
├─ auth/
├─ classes/
├─ config/
├─ dashboard/
├─ database/
├─ docs/
│  └─ screenshots/
├─ products/
├─ profile/
├─ students/
├─ users/
├─ assets/
│  ├─ css/
│  └─ uploads/
└─ index.php
```

## How to Run Locally (XAMPP)
1. Copy the project folder to `htdocs` (example: `C:\xampp\htdocs\smart_dashboard`).
2. Start **Apache** and **MySQL** from XAMPP Control Panel.
3. Create a database in phpMyAdmin (for example: `smart_dashboard`).
4. Import the SQL schema from [database/schema.sql](database/schema.sql).
5. Update database settings in [config/database.php](config/database.php) if needed.
6. Open the project in your browser:
   - `http://localhost/smart_dashboard`

## Screenshots
![Login Page](docs/screenshots/01-login-page.png)
![Admin Dashboard](docs/screenshots/02-admin-dashboard.png)
![Admin Profile Page](docs/screenshots/03-admin-profile-page.png)
![User Login Page](docs/screenshots/04-user-login-page.png)
![User Dashboard](docs/screenshots/05-user-dashboard.png)
![User Profile Page](docs/screenshots/06-user-profile-page.png)

## Notes for School Presentation
- This project focuses on clean UI/UX and secure PHP backend practices.
- Role-based access ensures admins and users have different permissions.
- Demo credentials (if any) should be changed before public use.
- Password reset is implemented with hashed tokens and expiry.
- Designed for responsive presentation on laptop and mobile screens.
