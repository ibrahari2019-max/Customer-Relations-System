# IAR/ABU Table Water Customer Portal & CRM System
**Institute for Agricultural Research, Ahmadu Bello University, Zaria, Nigeria**

A complete, functional, professional Customer Relationship Management (CRM) System with a Customer Portal for IAR/ABU Table Water.

---

## 🚀 How to Run Locally with XAMPP on Windows

### Prerequisites
1. Download and install [XAMPP for Windows](https://www.apachefriends.org/) (PHP 7.4, 8.0, 8.1, 8.2, or 8.3).
2. Start the **Apache** and **MySQL** modules from the XAMPP Control Panel.

---

### Step 1: Copy Project Folder to XAMPP `htdocs`
Copy the `iar-abu-crm` directory into your XAMPP web root:
```
C:\xampp\htdocs\iar-abu-crm
```

---

### Step 2: Import Database in phpMyAdmin
1. Open your web browser and navigate to:
   ```
   http://localhost/phpmyadmin/
   ```
2. Click **Import** in the top navigation bar.
3. Click **Choose File** and select:
   ```
   C:\xampp\htdocs\iar-abu-crm\database.sql
   ```
4. Click **Go** at the bottom of the page.
   - This creates the database `iar_abu_crm` with all normalized tables and inserts the demonstration products, user accounts, and initial settings.

---

### Step 3: Open the Application in Your Browser
Open:
```
http://localhost/iar-abu-crm/
```
The application will automatically detect its directory and route to the login page!

---

## 🔑 Demonstration Accounts

All demonstration accounts have the password: **`password123`**

### 1. Customer Accounts
| Name | Email / Identifier | Phone | Category |
| :--- | :--- | :--- | :--- |
| **Amina Bello** | `amina.bello@samaru-store.com` | `08139988776` | Retailer |
| **Engr. Garba Lawal** | `glawal@abu.edu.ng` | `08051234567` | Institution (Faculty of Agriculture) |
| **Sani Mohammed** | `sani.dist@gmail.com` | `08098765432` | Wholesale Distributor |

*Features for Customers:*
- Start customer-initiated conversations with IAR sales & logistics desk.
- Real-time portable AJAX chat polling.
- Place water orders (bags, bottles, dispenser jars & refills) with instant calculations.
- Track order processing status (Confirmed, In Production, Out for Delivery, Delivered).
- View and print official receipts.
- Register quality and packaging complaints.

---

### 2. Staff & Admin Accounts
| Name | University Email | Phone | Role |
| :--- | :--- | :--- | :--- |
| **Ibrahim Musa** | `imusa@iar.abu.edu.ng` | `08023456781` | Staff (Customer Desk Officer) |
| **Fatima Umar** | `fumar@iar.abu.edu.ng` | `08067891234` | Staff (Quality & Accounts) |
| **Dr. K. A. Sani** | `admin@iar.abu.edu.ng` | `08034567890` | Administrator |

*Features for Staff & Admin:*
- Customer conversation desk with real-time AJAX polling.
- Directly generate orders from customer chat conversations.
- Order management & dispatch tracking.
- Cashier reconciliation: record payments (Bank Transfer, POS, Cash, Cheque) and issue receipts.
- Customer directory with lifetime spend and order history.
- Quality assurance & complaint resolution desk.

---

## 🛠️ Architecture & Portability
- **Platform-Independent**: Dynamically resolves paths using `app_url()` helper. Runs seamlessly under `http://localhost/iar-abu-crm/` or custom virtual hosts.
- **Pure Core PHP & PDO**: Uses standard PHP PDO with prepared statements, preventing SQL injection.
- **Zero Build Tools Required**: UI styles and iziToast notification assets are delivered via standard CDNs. No Node.js or build steps required to run in XAMPP.
