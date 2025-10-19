-- Dump за таблица `products`
CREATE DATABASE IF NOT EXISTS rocket_store;
USE rocket_store;

DROP TABLE IF EXISTS products;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0
);

INSERT INTO products (name, price, quantity) VALUES
('Laptop', 1500.00, 5),
('Smartphone', 800.00, 10),
('Headphones', 120.00, 20),
('Keyboard', 60.00, 15),
('Mouse', 35.00, 25);
