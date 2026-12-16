# KlubHub – Sports Club Management Portal

KlubHub is a web-based sports club management application developed using PHP and MySQL.

The application provides a public portal for displaying club information, news, players and matches, while also providing an administration interface for managing the website content.

---

## Technologies Used

- PHP 8
- MySQL
- PDO
- HTML5
- CSS3
- Bootstrap 5
- JavaScript
- Sessions
- CSRF protection

---

## Features

### User Authentication
- User registration and login
- Session-based authentication
- User profile
- Role-based access for administrators and regular users
- Protected administration pages
- Custom 403 Forbidden page for unauthorized access

### News Management
- Display club news
- Create new news articles
- Edit existing news
- Delete news
- Administration interface for managing news

### Player Management
- Display club players
- Add new players
- Edit player information
- Delete players
- Administration interface for player management

### Match Management
- Display club matches
- Add new matches
- Edit match information
- Delete matches
- Administration interface for match management

### Contact & Messages
- Contact form for website visitors
- Messages stored in the database
- Administrators can review and delete received messages

### Administration Panel
Administrators have access to additional functionality for managing:

- News
- Players
- Matches
- Users
- Contact messages

---

## Database

The application uses a MySQL relational database for storing application data.

Database access is implemented using PHP PDO.

The database stores information related to:

- Users
- News
- Players
- Matches
- Contact messages

---

## Security

The application includes several basic security mechanisms:

- Session-based authentication
- Role-based authorization
- CSRF protection
- PDO prepared statements
- Input validation
- Protected administration routes
- Custom 403 access-denied page

---

## Project Structure

```text
KlubHub/
│
├── uploads/                  # Uploaded images
│
├── index.php                 # Home page
├── igraci.php                # Players page
├── utakmice.php              # Matches page
├── kontakt.php               # Contact page
│
├── login.php                 # User login
├── logout.php                # User logout
├── novi_korisnik.php         # User registration
├── moj_profil.php            # User profile
│
├── admin_vijesti.php         # News administration
├── admin_igraci.php          # Player administration
├── admin_utakmice.php        # Match administration
├── admin_poruke.php          # Contact message administration
│
├── auth.php                  # Authentication
├── auth_user.php             # User authorization
├── db.php                    # Database connection
├── nav.php                   # Navigation
├── footer.php                # Footer
├── 403.php                   # Forbidden access page
└── README.md
```

---

## Running the Application

### 1. Requirements

The project can be run locally using XAMPP or another PHP/MySQL environment.

Required:

- PHP 8+
- MySQL
- Apache

### 2. Project Setup

Place the project inside the XAMPP `htdocs` directory.

Example:

```text
C:\xampp\htdocs\KlubHub
```

### 3. Database Configuration

Copy `db.local.example.php` to `db.local.php` and enter your local MySQL settings. Alternatively, set the `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` environment variables.

Use a dedicated database account with access only to the project database. Never commit `db.local.php` or real credentials.

The original database schema is not included in this repository. A compatible local database with the tables used by the PHP application is required before it can run. This repository is a source-code portfolio, not a hosted demo.

Create a local `uploads/` directory if you intend to use image uploads.

### 4. Start the Application

Start Apache and MySQL using XAMPP and open:

```text
http://localhost/KlubHub/
```

---

## Screenshots

The following screenshots demonstrate the application interface.

<img width="2847" height="1384" alt="Snimka zaslona 2026-08-31 181454" src="https://github.com/user-attachments/assets/e886b013-8d91-440b-9f2f-b6c9e1f3ef5d" />
<img width="2840" height="1387" alt="Snimka zaslona 2026-08-31 181333" src="https://github.com/user-attachments/assets/2b8fbfaa-e461-4a04-8623-5b1b2272d969" />
<img width="2852" height="1370" alt="Snimka zaslona 2026-08-31 181349" src="https://github.com/user-attachments/assets/55f6a659-1f9b-41af-a538-1fcb061a7015" />
<img width="2866" height="1384" alt="Snimka zaslona 2026-08-31 181416" src="https://github.com/user-attachments/assets/e5bd2543-bbbb-4e91-bceb-ddab7a9110e0" />
<img width="2824" height="1398" alt="Snimka zaslona 2026-08-31 181429" src="https://github.com/user-attachments/assets/c17b29d7-f148-4c27-a0c4-0652bbcfb2cd" />
<img width="2875" height="1384" alt="Snimka zaslona 2026-08-31 181440" src="https://github.com/user-attachments/assets/4e2404fa-717a-4fda-b411-1523698edd02" />

