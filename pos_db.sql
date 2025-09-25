-- Base de datos para Sistema POS
CREATE DATABASE IF NOT EXISTS pos_database;
USE pos_database;

-- Tabla de usuarios
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'CASHIER', 'KITCHEN') DEFAULT 'CASHIER',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de categorías
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    position INT DEFAULT 1,
    active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de productos
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    price_clp INT NOT NULL,
    stock INT DEFAULT 0,
    image_url VARCHAR(500),
    active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Tabla de pedidos
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    folio VARCHAR(20) UNIQUE NOT NULL,
    customer_name VARCHAR(100),
    table_ref VARCHAR(20),
    notes TEXT,
    subtotal_clp INT NOT NULL,
    tax_clp INT NOT NULL,
    total_clp INT NOT NULL,
    status ENUM('PENDING', 'COOKING', 'READY', 'DELIVERED', 'CANCELLED') DEFAULT 'PENDING',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Tabla de items de pedidos
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    unit_price_clp INT NOT NULL,
    qty INT NOT NULL,
    line_total_clp INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Tabla de pagos
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    method ENUM('EFECTIVO', 'TARJETA') NOT NULL,
    amount_clp INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
);

-- Tabla de configuración del sistema
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insertar configuración por defecto
INSERT INTO settings (setting_key, setting_value) VALUES 
('business_name', 'Mi Restaurante'),
('tax_rate', '19'),
('currency', 'CLP'),
('address', ''),
('phone', ''),
('email', '');

-- Insertar usuario administrador por defecto
INSERT INTO users (username, email, password, role) VALUES 
('admin', 'admin@pos.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN');

-- Insertar categorías de ejemplo
INSERT INTO categories (name, position) VALUES 
('Bebidas', 1),
('Comida', 2),
('Postres', 3);

-- Insertar productos de ejemplo
INSERT INTO products (name, description, category_id, price_clp, stock) VALUES 
('Café Americano', 'Café negro americano', 1, 1500, 100),
('Hamburguesa Clásica', 'Hamburguesa con carne, lechuga, tomate y queso', 2, 4500, 50),
('Torta de Chocolate', 'Deliciosa torta de chocolate casera', 3, 2500, 25);
