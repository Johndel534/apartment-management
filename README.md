# 🏢 ApartaManage — Apartment Management System

A complete **CRUD API in PHP** with a connected frontend, built for a final exam project. Uses XAMPP (Apache + MySQL).

---

## 📁 Project Structure

```
apartment-management/
├── config/
│   └── database.php       # DB connection (XAMPP defaults)
├── api/
│   ├── index.php          # API router
│   ├── apartments.php     # Apartments CRUD
│   ├── tenants.php        # Tenants CRUD
│   ├── leases.php         # Leases CRUD
│   ├── payments.php       # Payments CRUD
│   └── dashboard.php      # Dashboard stats
├── frontend/
│   └── index.html         # Full frontend UI
├── apartment_db.sql       # Database schema + sample data
├── .htaccess              # URL rewriting
└── README.md
```

---

## ⚙️ Setup Instructions

### 1. Install XAMPP
Download from [https://www.apachefriends.org](https://www.apachefriends.org) and install.

### 2. Place the project
Copy the entire `apartment-management` folder to:
```
C:\xampp\htdocs\apartment-management\
```

### 3. Start XAMPP
Open XAMPP Control Panel → Start **Apache** and **MySQL**.

### 4. Create the database
- Go to [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
- Click **Import** → Choose `apartment_db.sql` → Click **Go**

### 5. Open the frontend
Go to: [http://localhost/apartment-management/frontend/index.html](http://localhost/apartment-management/frontend/index.html)

---

## 🔌 API Endpoints

Base URL: `http://localhost/apartment-management/api`

### Apartments
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/apartments` | Get all apartments |
| GET | `/apartments/{id}` | Get one apartment |
| POST | `/apartments` | Create apartment |
| PUT | `/apartments/{id}` | Update apartment |
| DELETE | `/apartments/{id}` | Delete apartment |

### Tenants
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/tenants` | Get all tenants |
| GET | `/tenants/{id}` | Get one tenant |
| POST | `/tenants` | Create tenant |
| PUT | `/tenants/{id}` | Update tenant |
| DELETE | `/tenants/{id}` | Delete tenant |

### Leases
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/leases` | Get all leases |
| GET | `/leases/{id}` | Get one lease |
| POST | `/leases` | Create lease |
| PUT | `/leases/{id}` | Update lease |
| DELETE | `/leases/{id}` | Delete lease |

### Payments
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/payments` | Get all payments |
| GET | `/payments/{id}` | Get one payment |
| POST | `/payments` | Record payment |
| PUT | `/payments/{id}` | Update payment |
| DELETE | `/payments/{id}` | Delete payment |

### Dashboard
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/dashboard` | Get summary stats |

---

## 🗄️ Database Tables

- **apartments** — unit number, floor, type, area, rent price, status
- **tenants** — name, email, phone, government ID, emergency contact
- **leases** — links apartment + tenant, dates, rent, deposit, status
- **payments** — links to lease, amount, method, period, status

---

## 🛠️ Tech Stack

- **Backend:** PHP 8+ with PDO
- **Database:** MySQL via XAMPP
- **Frontend:** Vanilla HTML, CSS, JavaScript
- **Server:** Apache (XAMPP)

---

## 👤 Author

**[Your Name]**  
Final Exam — CRUD API with PHP  
[Your School / Course]
