-- Garage Service Center Database Schema
-- Mid-Scale Project

-- Create database
CREATE DATABASE IF NOT EXISTS garage_db;
USE garage_db;

-- Users table (staff and admins)
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(20),
    role ENUM('admin', 'mechanic', 'receptionist', 'manager') DEFAULT 'receptionist',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    pincode VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Vehicles table
CREATE TABLE IF NOT EXISTS vehicles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    vehicle_number VARCHAR(20) UNIQUE NOT NULL,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    vehicle_type ENUM('car', 'bike', 'truck', 'other') DEFAULT 'car',
    registration_year INT,
    chassis_number VARCHAR(50),
    engine_number VARCHAR(50),
    fuel_type ENUM('petrol', 'diesel', 'electric', 'hybrid') DEFAULT 'petrol',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Services table
CREATE TABLE IF NOT EXISTS services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    service_name VARCHAR(100) NOT NULL,
    description TEXT,
    category ENUM('repair', 'maintenance', 'inspection', 'emergency', 'accessory') DEFAULT 'repair',
    estimated_time INT, -- in minutes
    base_price DECIMAL(10,2),
    is_active ENUM('yes', 'no') DEFAULT 'yes',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Service Advisors table
CREATE TABLE IF NOT EXISTS service_advisors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    employee_id VARCHAR(20) UNIQUE,
    phone VARCHAR(20),
    email VARCHAR(100),
    specialization VARCHAR(100),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Job Cards table
CREATE TABLE IF NOT EXISTS job_cards (
    id INT PRIMARY KEY AUTO_INCREMENT,
    job_card_number VARCHAR(20) UNIQUE NOT NULL,
    vehicle_id INT NOT NULL,
    customer_id INT NOT NULL,
    service_advisor_id INT,
    assigned_mechanic_id INT,
    service_type VARCHAR(100) NOT NULL,
    complaint TEXT,
    km_reading INT,
    fuel_level VARCHAR(20),
    status ENUM('pending', 'in_progress', 'waiting_for_parts', 'completed', 'delivered', 'cancelled') DEFAULT 'pending',
    estimated_completion DATETIME,
    actual_completion DATETIME,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (service_advisor_id) REFERENCES service_advisors(id),
    FOREIGN KEY (assigned_mechanic_id) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Job Card Services (many-to-many)
CREATE TABLE IF NOT EXISTS job_card_services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    job_card_id INT NOT NULL,
    service_id INT NOT NULL,
    quantity INT DEFAULT 1,
    rate DECIMAL(10,2),
    total DECIMAL(10,2),
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id)
);

-- Parts/Inventory table
CREATE TABLE IF NOT EXISTS parts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    part_number VARCHAR(50) UNIQUE NOT NULL,
    part_name VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    brand VARCHAR(50),
    vehicle_compatibility TEXT,
    unit_price DECIMAL(10,2) NOT NULL,
    selling_price DECIMAL(10,2),
    quantity_in_stock INT DEFAULT 0,
    min_stock_level INT DEFAULT 5,
    location VARCHAR(50),
    is_active ENUM('yes', 'no') DEFAULT 'yes',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Parts Used in Job Cards
CREATE TABLE IF NOT EXISTS parts_used (
    id INT PRIMARY KEY AUTO_INCREMENT,
    job_card_id INT NOT NULL,
    part_id INT NOT NULL,
    quantity INT DEFAULT 1,
    rate DECIMAL(10,2),
    total DECIMAL(10,2),
    status ENUM('pending', 'used', 'returned') DEFAULT 'pending',
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (part_id) REFERENCES parts(id)
);

-- Invoices table
CREATE TABLE IF NOT EXISTS invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    job_card_id INT NOT NULL,
    invoice_date DATE NOT NULL,
    subtotal DECIMAL(10,2),
    tax_amount DECIMAL(10,2),
    discount_amount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2),
    payment_status ENUM('pending', 'partial', 'paid') DEFAULT 'pending',
    payment_method ENUM('cash', 'card', 'upi', 'bank_transfer', 'online') DEFAULT 'cash',
    payment_date DATE,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'upi', 'bank_transfer', 'online') NOT NULL,
    payment_reference VARCHAR(100),
    payment_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id)
);

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    vehicle_id INT,
    service_type VARCHAR(100),
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('scheduled', 'confirmed', 'completed', 'cancelled', 'no_show') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
);

-- Service History table
CREATE TABLE IF NOT EXISTS service_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vehicle_id INT NOT NULL,
    job_card_id INT,
    service_date DATE NOT NULL,
    service_type VARCHAR(100),
    next_service_due DATE,
    km_reading INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id)
);

-- Activity Log table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100),
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, full_name, email, phone, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin', 'admin@garage.com', '9876543210', 'admin');

-- Insert sample services
INSERT INTO services (service_name, description, category, estimated_time, base_price) VALUES
('General Service', 'Complete general service including oil change, filter replacement', 'maintenance', 120, 1500.00),
('Oil Change', 'Engine oil and filter replacement', 'maintenance', 30, 500.00),
('Brake Service', 'Brake pad replacement and brake system check', 'repair', 60, 800.00),
('Battery Check', 'Battery health check and terminal cleaning', 'inspection', 15, 200.00),
('Tire Rotation', 'Tire rotation and pressure check', 'maintenance', 20, 300.00),
('AC Service', 'AC gas refilling and system check', 'repair', 90, 1200.00),
('Engine Tune-up', 'Engine tuning and spark plug replacement', 'repair', 90, 1000.00),
('Wheel Alignment', 'Front and rear wheel alignment', 'maintenance', 45, 500.00),
('Car Wash', 'Exterior and interior cleaning', 'accessory', 45, 400.00),
('Full Inspection', 'Complete 50-point vehicle inspection', 'inspection', 60, 750.00);

-- Insert sample parts
INSERT INTO parts (part_number, part_name, category, brand, unit_price, selling_price, quantity_in_stock) VALUES
('ENG-001', 'Engine Oil 5W30', 'Oil', 'Mobil', 250, 350, 50),
('ENG-002', 'Oil Filter', 'Filter', 'Bosch', 150, 200, 30),
('BRK-001', 'Brake Pad Front', 'Brakes', 'Bosch', 800, 1100, 20),
('BRK-002', 'Brake Pad Rear', 'Brakes', 'Bosch', 700, 950, 20),
('BAT-001', 'Car Battery 12V', 'Battery', 'Exide', 2500, 3200, 15),
('TIR-001', 'Tyre 175/65 R14', 'Tyre', 'Apollo', 3500, 4200, 40),
('AIR-001', 'Air Filter', 'Filter', 'Bosch', 200, 280, 40),
('CAB-001', 'Cabin Air Filter', 'Filter', 'Bosch', 250, 350, 25),
('SPK-001', 'Spark Plug Set', 'Ignition', 'Bosch', 400, 550, 30),
('CLU-001', 'Clutch Plate', 'Clutch', 'Exedy', 1500, 2000, 10);