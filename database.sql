CREATE TABLE menu_admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE menu_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE menu_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  type ENUM('food','drink') NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES menu_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE menu_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  whatsapp VARCHAR(20) NOT NULL,
  order_type ENUM('eat_in','takeaway') NOT NULL,
  notes TEXT NULL,
  food_total DECIMAL(10,2) NOT NULL DEFAULT 0,
  drinks_total DECIMAL(10,2) NOT NULL DEFAULT 0,
  takeaway_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  grand_total DECIMAL(10,2) NOT NULL,
  status ENUM('pending','awaiting_confirmation','paid','expired','cancelled') NOT NULL DEFAULT 'pending',
  proof_image VARCHAR(255) NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE menu_order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  item_id INT NULL,
  name VARCHAR(120) NOT NULL,
  type ENUM('food','drink') NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES menu_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO menu_settings (setting_key, setting_value) VALUES
('restaurant_name','My Restaurant'),
('welcome_message','Fresh meals, cold drinks, served with love.'),
('currency','₦'),
('takeaway_fee','300'),
('bank_name','Your Bank Name'),
('account_name','Your Account Name'),
('account_number','0123456789'),
('restaurant_whatsapp','2348012345678'),
('payment_timeout_seconds','120');