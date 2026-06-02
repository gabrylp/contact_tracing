Contact Tracing System Guide

Overview
This project is a PHP and MySQL-based contact tracing system designed for our final project "Simple Contact Tracing Application (Building a CRUD Web Application with Database Integration II)".

System Requirements
The project should run in a local XAMPP(v3.3.0) environment with Apache and MySQL enabled. The project folder should be placed inside the htdocs directory so it can be accessed through the browser using a local URL.

Project Setup
1. Copy the project folder into the htdocs directory inside the XAMPP installation.
2. Open the XAMPP Control Panel and start Apache and MySQL.
3. Open phpMyAdmin, create the database if needed(name it "contact_tracing"), then import the included .sql file in the database folder named contact_tracing.sql.
4. Check includes/db.php and confirm that the database name, username, and password match the local XAMPP configuration.

Open the browser and go to the local project URL, such as http://localhost/contact-tracing/.

Main Features

User Functions
- The system allows first-time users to register by entering their ID number, full name, address, contact number, and email. After successful registration, the system automatically records their time-in.
- Returning users can enter their ID number to retrieve their previously saved information and sign in again without filling out the full form. The application also records sign-out time to track when the visitor leaves the office.

Guest Handling
- Guests can register without a USC ID number. The system may generate a guest identifier that can be used for future sign-in and sign-out.

Administrator Functions
- The administrator can search records using fields such as city, barangay, province, ID number, name, and date or time entered.
- The admin panel may also include bulk selection and bulk delete for faster record cleanup.

Admin

Admin Login(Hardcoded, can be changed in admin>login.php line 13 & 14)
username - admin
password - admin123