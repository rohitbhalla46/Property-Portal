# GharDhundo — Property Listing Portal
### Built with Core PHP 8 + MySQL + Bootstrap 5

---

## Setup in 4 Steps

### Step 1 — Copy project files
Copy `property-portal` folder into:
- XAMPP: `C:/xampp/htdocs/property-portal`
- WAMP:  `C:/wamp64/www/property-portal`

### Step 2 — Start XAMPP
Start **Apache** and **MySQL** from XAMPP Control Panel.

### Step 3 — Set DB credentials (if needed)
Open `db.php` — change these if your MySQL password is not empty:
```php
define('DB_USER', 'root');
define('DB_PASS', '');   // most XAMPP installs have no password
```
The database and all tables are **auto-created** on first load.

### Step 4 — Open in browser
```
http://localhost/property-portal/
```

---

## Default Admin Login
```
Email:    admin@ghardhundo.com
Password: admin123
```

---

## Modules (10 total)
1. Auth — Register / Login (Buyer, Seller, Admin roles)
2. Browse Properties — Search by city, type, BHK, price
3. Property Detail — Gallery, amenities, contact seller
4. Post Property — Seller uploads listing with photos
5. Edit / Delete Property
6. Favourites — Buyers save properties
7. Enquiry System — Buyer messages seller, seller replies
8. Seller Dashboard — Stats + property list + enquiries
9. Admin Panel — Approve/reject listings, view users
10. Finance Tools — EMI Calculator, Affordability, Appreciation

---

## How it works
- Seller posts property → status = pending
- Admin approves it → appears on public listing
- Buyer saves/enquires → Seller replies from inbox

Built by Rohit Bhalla
