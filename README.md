# School Fee Management Portal 🏫💰

A modern, high-performance, **flat-rate student fee tracking and billing system** designed for K-12 schools, academies, and learning centers. Built on a clean, secure native PHP core, optimized Vanilla CSS variables, and transactional MySQL databases.

---

## 🌟 Key Features

* **Flat-Rate Billing & Classes**: Completely streamlined codebase that removes complex academic year subdivisions, grouping classes and enrollments directly for intuitive student tracking.
* **Dynamic Installments Schedule**: Divides class fees into standard installment allocations (40% / 30% / 30% split) with exact automatic rounding and automated tracking.
* **Offline Payments & Dynamic Receipts**: Seamless cash receipt entry by administrators, auto-generating printable payment vouchers with unique sequence numbering (`REC-2026-XXXXX`).
* **InteractiveDefaulters & Metrics Dashboard**: Rich Chart.js analytics for real-time tracking of revenue collections, pending installments, and class-wise payment audits.
* **Premium Annual Fee Certificates**: On-demand student-facing portal generating single, flat, tax-compliant annual fee statements listing all payments in a clean table format.

---

## 🛠️ Technology Stack

* **Core Language**: PHP (Native & secure)
* **Database**: MySQL (InnoDB, relational integrity constraints)
* **Frontend**: Responsive Vanilla CSS, Chart.js Analytics
* **Integration**: Razorpay payment gateway options

---

## ⚙️ Installation & Setup

1. **Clone the repository** into your local web server directory (e.g., XAMPP `htdocs/feeportal`):
   ```bash
   git clone <your-new-repository-url>
   ```
2. **Setup the Database**:
   * Create a new database in phpMyAdmin (e.g., `feeportal`).
   * Import the schema definition: [database/schema.sql](file:///d:/XAMPP/htdocs/feeportal/database/schema.sql).
   * Import the premium seed data: [database/seed.sql](file:///d:/XAMPP/htdocs/feeportal/database/seed.sql).
3. **Environment Configuration**:
   * Configure your database credentials in your local `.env` file:
     ```env
     DB_HOST=localhost
     DB_NAME=feeportal
     DB_USER=root
     DB_PASS=
     ```
4. **Access the System**:
   * Open your browser and navigate to `http://localhost/feeportal`.

---

## 🔑 Default Credentials

### 👥 Administrator Panel
* **URL**: `http://localhost/feeportal/admin/login.php`
* **Username**: `piyas@gmail.com`
* **Password**: `Navyas#26`

### 🎓 Student Portal
* **URL**: `http://localhost/feeportal/login.php`
* **Registration Number**: `REG2026001` (Aditya Verma) or `REG2026003` (Aarav Sharma)
* **Password (DOB)**: `2011-04-15` (for Aditya) or `2022-03-12` (for Aarav)

---

*Developed and optimized with 💜 by Kamesh A.*
