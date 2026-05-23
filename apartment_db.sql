-- apartment_db.sql
-- Run this file to set up the database

CREATE DATABASE IF NOT EXISTS apartment_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE apartment_db;

-- Apartments table
CREATE TABLE IF NOT EXISTS apartments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    unit_number VARCHAR(20)  NOT NULL UNIQUE,
    floor       INT          NOT NULL,
    type        ENUM('Studio','1BR','2BR','3BR','Penthouse') NOT NULL DEFAULT '1BR',
    area_sqm    DECIMAL(8,2) NOT NULL,
    rent_price  DECIMAL(10,2) NOT NULL,
    status      ENUM('Available','Occupied','Under Maintenance') NOT NULL DEFAULT 'Available',
    description TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tenants table
CREATE TABLE IF NOT EXISTS tenants (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    first_name   VARCHAR(100) NOT NULL,
    last_name    VARCHAR(100) NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    phone        VARCHAR(30)  NOT NULL,
    id_type      VARCHAR(50),
    id_number    VARCHAR(100),
    emergency_contact VARCHAR(150),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Leases table
CREATE TABLE IF NOT EXISTS leases (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    apartment_id  INT NOT NULL,
    tenant_id     INT NOT NULL,
    start_date    DATE NOT NULL,
    end_date      DATE NOT NULL,
    monthly_rent  DECIMAL(10,2) NOT NULL,
    deposit       DECIMAL(10,2) NOT NULL DEFAULT 0,
    status        ENUM('Active','Expired','Terminated') NOT NULL DEFAULT 'Active',
    notes         TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (apartment_id) REFERENCES apartments(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id)    REFERENCES tenants(id)    ON DELETE CASCADE
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    lease_id     INT NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    method       ENUM('Cash','Bank Transfer','GCash','Maya','Check') NOT NULL DEFAULT 'Cash',
    period_month VARCHAR(7) NOT NULL COMMENT 'Format: YYYY-MM',
    status       ENUM('Paid','Pending','Overdue') NOT NULL DEFAULT 'Paid',
    notes        TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lease_id) REFERENCES leases(id) ON DELETE CASCADE
);

-- Sample data
INSERT INTO apartments (unit_number, floor, type, area_sqm, rent_price, status, description) VALUES
('101', 1, 'Studio', 28.00, 8000.00,  'Available',  'Cozy studio with garden view'),
('102', 1, '1BR',    45.00, 12000.00, 'Occupied',   'Bright 1BR with balcony'),
('201', 2, '2BR',    72.00, 18000.00, 'Available',  'Spacious 2BR with city view'),
('202', 2, '2BR',    70.00, 17500.00, 'Occupied',   'Corner unit, lots of natural light'),
('301', 3, '3BR',    95.00, 25000.00, 'Available',  'Family-sized 3BR'),
('PH1', 4, 'Penthouse', 150.00, 45000.00, 'Available', 'Luxury penthouse with rooftop access');

INSERT INTO tenants (first_name, last_name, email, phone, id_type, id_number, emergency_contact) VALUES
('Maria', 'Santos',  'maria.santos@email.com',  '09171234567', 'PhilHealth', 'PH-123456', 'Juan Santos - 09179999999'),
('Jose',  'Reyes',   'jose.reyes@email.com',    '09281234567', 'SSS',        'SS-654321', 'Ana Reyes - 09288888888');

INSERT INTO leases (apartment_id, tenant_id, start_date, end_date, monthly_rent, deposit, status) VALUES
(2, 1, '2025-01-01', '2025-12-31', 12000.00, 24000.00, 'Active'),
(4, 2, '2025-03-01', '2026-02-28', 17500.00, 35000.00, 'Active');

INSERT INTO payments (lease_id, amount, payment_date, method, period_month, status) VALUES
(1, 12000.00, '2025-01-05', 'GCash',         '2025-01', 'Paid'),
(1, 12000.00, '2025-02-04', 'Bank Transfer', '2025-02', 'Paid'),
(1, 12000.00, '2025-03-06', 'GCash',         '2025-03', 'Paid'),
(2, 17500.00, '2025-03-02', 'Cash',          '2025-03', 'Paid'),
(2, 17500.00, '2025-04-03', 'Cash',          '2025-04', 'Paid');
