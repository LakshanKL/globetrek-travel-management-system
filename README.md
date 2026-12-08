# GlobeTrek Adventures: Travel & Tourism Management System

A web-based travel and tourism management system built with **PHP, MySQL,
JavaScript, HTML and CSS**. Customers can browse and book tour packages,
while staff and admins manage packages, bookings and customer queries.

## Features

**Customer**
- Register, log in and manage profile
- Browse tour packages with availability
- Book packages and make payments
- View booking history and submit queries

**Staff**
- Add, edit and delete tour packages (with image upload)
- Confirm or cancel bookings
- Respond to customer queries
- Manage accommodations

**Admin**
- Dashboard overview
- Manage users and staff
- Assign queries to staff
- View reports
## Screenshots

### Home Page
![Home Page](Screenshots/Home.png)

### Packages
![Packages](Screenshots/Packages.png)

## Tech Stack
- **Backend:** PHP
- **Database:** MySQL
- **Frontend:** HTML, CSS, JavaScript (client-side form validation)
- **Server:** Apache (XAMPP)

## Database
The database has 7 tables: `users`, `tour_packages`, `accommodations`,
`bookings`, `payments`, `queries` and `reviews`.
The full schema and sample data are in `database.sql`.

## How to Run Locally
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy the `globetrek` folder to `C:\xampp\htdocs\`.
3. Open `http://localhost/phpmyadmin` and import `database.sql`.
4. Open `http://localhost/globetrek/` in your browser.

## Demo Accounts
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@globetrek.com | password |
| Staff | staff1@globetrek.com | password |
| Customer | customer1@gmail.com | password |

> These are sample accounts for local testing only.

## Project Info
Developed as a university project for the Data Science / Computing programme.
