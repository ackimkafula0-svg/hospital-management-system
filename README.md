# 🏥 Hospital Management System

![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Linux](https://img.shields.io/badge/Linux-FCC624?style=for-the-badge&logo=linux&logoColor=black)

## Overview

A full-stack Hospital Management System developed to demonstrate
web development, relational database design and secure user
management.

The system provides separate interfaces and permissions for
administrators, doctors and receptionists.

## Features

- Secure login and logout
- Role-based access control
- User account management
- Staff password reset
- Patient registration and management
- Doctor profile management
- Appointment booking and status management
- Duplicate appointment prevention
- Prescription record management
- Role-specific dashboards

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Web page structure |
| CSS3 | Styling and responsive design |
| JavaScript | Client-side interactivity |
| PHP | Backend logic |
| MariaDB / MySQL | Relational database |
| Apache / XAMPP | Local development server |
| Ubuntu Linux | Development environment |

## Project Structure

```text
hospital-management-system/
├── index.html
├── html/
├── css/
├── js/
├── php/
├── database/
└── README.md
```

## Database Design

The system uses five relational tables:

- users
- patients
- doctors
- appointments
- prescriptions

Primary keys, foreign keys and unique constraints help
maintain data integrity.

## Security Features

- Password hashing and verification
- PDO prepared statements
- PHP session authentication
- Server-side authorization
- CSRF protection
- Input validation
- HTML output escaping
- Private database configuration

## Installation

1. Install XAMPP.
2. Clone this repository into the XAMPP htdocs directory.
3. Start Apache and MariaDB.
4. Import database/hospital.sql.
5. Configure a restricted database account and the private
   database configuration required by php/db.php.
6. Provision an initial administrator with a hashed password.
7. Open http://localhost/hospital-management-system/.

The repository does not contain private database credentials
or pre-created login accounts.

## Future Improvements

- Audit logging
- Two-factor authentication
- Appointment duration management
- Automated backups
- Enhanced reporting
- Production-grade security controls

## Project Purpose

Developed as an academic and portfolio project to demonstrate
practical knowledge of full-stack web development and databases.

This is an educational prototype, not a production medical system.

## Developer

**Ackim Kafula**

Bachelor of ICT (Pure) Student | Rockview University

Interests: Cybersecurity, Networking, Software Development
and Data Analytics.

### Code • Create • Conquer 👑
EOF
