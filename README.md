# Library Reservation System

A web-based **Library Reservation System** built using **PHP** and **SQL**. This project allows users to register, log in, search for library items, and reserve them through a simple and functional interface.

## Overview

This assignment was developed as part of a **Web Development** course to demonstrate the use of server-side scripting, database integration, and user authentication in a real-world style application.

The system supports core library reservation features such as user account management, item search, and reservation tracking.

## Features

- user registration and login
- secure session handling
- search for library items
- reserve available items
- view personal reservations
- logout functionality
- reusable header and footer components
- database connectivity with SQL

## Technologies Used

- **Frontend:** HTML, CSS
- **Backend:** PHP
- **Database:** MySQL / SQL
- **Server Environment:** XAMPP / WAMP / Localhost

## Project Structure

```bash
Library-Reservation-System/
│
├── database.php            # database connection
├── database.sql            # database schema / sample data
├── header.php              # common header
├── footer.php              # common footer
├── index.php               # homepage
├── login.php               # user login
├── logout.php              # user logout
├── register.php            # user registration
├── search.php              # search library items
├── reserve.php             # reserve books/items
├── my_reservations.php     # view user reservations
└── README.md
