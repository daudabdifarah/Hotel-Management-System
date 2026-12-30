# Som Hotel - Hotel Management System

A system for managing a hotel. It has a public website and an admin dashboard.

## Group Members

| No | ID | Full Name |
|---|---|---|
| 1 | C1231022 | Daud Abdi Farah |
| 2 | C1231087 | Maida Dahir Mohamed |
| 3 | C1230826 | Hikma Nur Abdulle |

## Technology

```
Browser (Frontend)
├── HTML5, CSS3           page layout and design
├── Bootstrap 5.3.3       responsive design
├── Bootstrap Icons       icons
├── Google Fonts          Inter, Playfair Display
├── JavaScript            page actions
├── jQuery 3.7.1 (AJAX)   send data without reloading the page
├── SweetAlert2 11        popup messages
└── Chart.js 4            report charts
        │
        │  request / JSON
        ▼
Server (Backend)
└── PHP 8+                controllers, models, login and security
        │
        │  MySQLi
        ▼
Database
└── MySQL / MariaDB       6 tables

Local server: XAMPP or Laragon (Apache + MySQL)
```

## Parts of the system

- **Website:** Home, About, Rooms, Room details, Services, Booking, Contact, Login, Register, Password reset.
- **Dashboard:** Bookings, Customers, Rooms, Staff, Payments, Users, Reports, Settings.

## Folders

```
Hotel-Management-System/
├── index.php        sends you to the website
├── config/          settings, database, login, permissions, security
├── models/          SQL and data
├── controllers/     handle requests and send back JSON
├── views/
│   ├── public/      website pages
│   ├── admin/       dashboard (modules/)
│   ├── includes/    header, footer, menu
│   └── assets/      css/ and uploads/
├── scripts/         JavaScript
└── database/        SQL file and connection test
```

How data moves: `views` → `scripts` → `controllers` → `models` / database → JSON → screen.

## Database

Name: `hotel_management_system`

| Table | What it stores |
|---|---|
| users | people who use the system |
| rooms | hotel rooms |
| customers | hotel guests |
| staff | employees |
| bookings | room bookings (linked to customers and rooms) |
| payments | payments (linked to bookings) |

All 6 tables have Create, Read, Update and Delete.

## How to install (XAMPP or Laragon)

1. Put the `Hotel-Management-System` folder in `htdocs` (XAMPP) or `www` (Laragon).
2. Start **Apache** and **MySQL**.
3. In phpMyAdmin, click **Import** and choose `database/hotel_management_system.sql`. Skip this step if the database and tables already exist.
4. Open `config/database.php` and enter your MySQL details:

   | Setting | Current value |
   |---|---|
   | Host | `localhost` |
   | Port | `3306` |
   | User | `Daud` |
   | Password | `123` |
   | Database | `hotel_management_system` |

   The MySQL user must already exist. If you get a "socket" error, change Host to `127.0.0.1`.
5. Open `http://localhost/Hotel-Management-System/database/check_connection.php`. When everything is green, **delete that file**.
6. Open the website: `http://localhost/Hotel-Management-System/`

You need internet, because Bootstrap, Chart.js, fonts and some images are loaded from online.

## First account

- If the `users` table is empty, click Register. This first person becomes the **Admin**.
- After that, Register is closed. The Admin creates accounts for other people.
- Admin login: `http://localhost/Hotel-Management-System/views/admin/login.php`

## Roles

| Role | What this role can do |
|---|---|
| Admin | everything |
| Manager | rooms, bookings, staff (full access); customers, payments, reports (view only) |
| Receptionist | customers, bookings (full access); rooms (view only) |
| Accountant | payments (full access); bookings, reports (view only) |

## How the work is done

### 1. Booking

1. A guest books on the website, or a staff member adds the booking in the dashboard.
2. A website booking starts as **Pending**. Staff see it in the notification bell (after the page is loaded or refreshed).
3. Staff **Confirm** it or **Cancel** it. After it is confirmed, the website shows the room as **Booked** until the check-out date.
4. When the guest arrives, staff click **Check in**. This is possible from the check-in date until the day before check-out. The booking stays Confirmed.
5. When the guest leaves, staff click **Complete**.

Rules: check-out must be after check-in, the longest stay is 365 nights, and two confirmed bookings of one room cannot use the same dates. Total price = room price x number of nights.

### 2. Payment

1. Open Payments and click Add.
2. Choose the booking, amount, method and date. A new payment is always **Paid**.
3. The payment date must be the booking's check-out date.
4. The amount cannot be more than the balance, and a cancelled booking cannot get a new payment.

### 3. Rooms, customers and staff

- **Rooms:** add the number, type and price. A room in **Maintenance** cannot be booked.
- **Customers:** a website booking saves the guest as a customer automatically.
- **Staff:** a new hire date cannot be in the past.

### 4. Input checks

- Names use letters only (spaces, `.`, `'` and `-` are allowed).
- A phone number needs at least 6 digits.
- Prices and payment amounts must be greater than 0.

## Security

- Passwords are hashed.
- A session ends after 5 minutes with no activity.
- If you choose "Remember me", your login is remembered for 30 days.
- After 5 wrong logins, that browser must wait 5 minutes.
- POST requests are protected with a CSRF token.
- Profile pictures: JPG, PNG or WebP only.

## Before you put it online

- In `config/config.php`, set `SITE_URL` to your domain. Without it, password reset emails are not sent.
- In `config/config.php`, set `APP_DEBUG` to `false`. When it is `true`, the password reset link is shown on screen on the server computer (localhost).
- Set up email (SMTP) so password reset works.
- Use a strong MySQL password. Do not use `123`.
- Use HTTPS.
- Never share `config/secret.php` (it is created automatically).
- Delete `database/check_connection.php`.
