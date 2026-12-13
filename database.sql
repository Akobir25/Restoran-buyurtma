-- Samarqand Darvoza — ma'lumotlar bazasi (MySQL / MariaDB)
CREATE DATABASE IF NOT EXISTS samarqand_darvoza CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE samarqand_darvoza;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(60) NOT NULL,
  username VARCHAR(20) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  phone VARCHAR(13) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dishes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  category ENUM('milliy','fastfood','salat','ichimlik','desert') NOT NULL,
  description VARCHAR(200) NOT NULL DEFAULT '',
  weight VARCHAR(30) NOT NULL DEFAULT '',
  price INT NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  customer VARCHAR(60) NOT NULL,
  phone VARCHAR(13) NOT NULL,
  place VARCHAR(20) NOT NULL,
  payment VARCHAR(20) NOT NULL,
  subtotal INT NOT NULL,
  service INT NOT NULL,
  total INT NOT NULL,
  status ENUM('yangi','tayyorlanmoqda','tayyor','yetkazildi','bekor') NOT NULL DEFAULT 'yangi',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  dish_id INT NULL,
  name VARCHAR(60) NOT NULL,
  price INT NOT NULL,
  qty INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (dish_id) REFERENCES dishes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO dishes (name, category, description, weight, price, image) VALUES
('To''y Oshi (Maxsus)','milliy','Qazi, bedana tuxum','400 gr',42000,'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?w=500&q=80'),
('Qozon Kabob','milliy','Qo''y go''shti, kartoshka','380 gr',56000,'https://images.unsplash.com/photo-1544025162-d76694265947?w=500&q=80'),
('Tandir Somsa (2 dona)','milliy','Qarsildoq xamir, go''sht','250 gr',24000,'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=500&q=80'),
('Double Chizburger','fastfood','2x kotlet, cheddar','320 gr',36000,'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=500&q=80'),
('Pepperoni Pitsa','fastfood','32 sm, motsarella','550 gr',68000,'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=500&q=80'),
('Grecheskiy Salat','salat','Brinza, zaytun, bodring','250 gr',28000,'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=500&q=80'),
('Muzdek Moxito','ichimlik','Laym, yalpiz, muz','450 ml',18000,'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=500&q=80'),
('San-Sebastyan Chizkeyk','desert','Shokoladli sous bilan','180 gr',32000,'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?w=500&q=80');
