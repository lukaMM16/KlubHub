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

Configure the MySQL connection in `db.php` according to your local environment.

Example configuration:

```php
$host = 'localhost';
$port = '3306';
$dbname = 'your_database';
$username = 'root';
$password = '';
```

Do not commit real database credentials to a public repository.

### 4. Start the Application

Start Apache and MySQL using XAMPP and open:

```text
http://localhost/KlubHub/
```

---

## Screenshots

Screenshots of the application interface can be added here to demonstrate the main features of the project.

---

## About the Project

KlubHub was developed as a university project to demonstrate practical knowledge of PHP web development, relational databases, authentication, CRUD operations and basic web application security.
