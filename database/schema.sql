-- PechPal – databaseschema (MySQL 8 / MariaDB 10.6+)
-- Importeer in phpMyAdmin in een lege database `pechpal` (collatie utf8mb4_unicode_ci).
-- Let op: dit script verwijdert eerst bestaande tabellen.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS invoices, call_closures, call_returns, calls, subscriptions, tariffs,
                     vehicles, mechanics, employees, customers, accounts;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('klant','pechverhelper','medewerker','admin') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  account_id INT NOT NULL UNIQUE,
  firstname VARCHAR(100) NOT NULL,
  lastname VARCHAR(100) NOT NULL,
  FOREIGN KEY (account_id) REFERENCES accounts(id)
) ENGINE=InnoDB;

CREATE TABLE employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  account_id INT NOT NULL UNIQUE,
  firstname VARCHAR(100) NOT NULL,
  lastname VARCHAR(100) NOT NULL,
  FOREIGN KEY (account_id) REFERENCES accounts(id)
) ENGINE=InnoDB;

CREATE TABLE mechanics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  account_id INT NOT NULL UNIQUE,
  firstname VARCHAR(100) NOT NULL,
  lastname VARCHAR(100) NOT NULL,
  status ENUM('beschikbaar','bezig','offline') NOT NULL DEFAULT 'offline',
  active TINYINT(1) NOT NULL DEFAULT 1,
  picture VARCHAR(255) NULL,
  lat DECIMAL(9,6) NULL,
  lng DECIMAL(9,6) NULL,
  eta_minutes INT NULL,
  location_updated_at DATETIME NULL,
  FOREIGN KEY (account_id) REFERENCES accounts(id)
) ENGINE=InnoDB;

CREATE TABLE vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  license_plate VARCHAR(20) NOT NULL UNIQUE,
  brand VARCHAR(100) NOT NULL,
  model VARCHAR(100) NOT NULL,
  fuel ENUM('benzine','diesel','elektrisch','hybride','lpg','cng') NOT NULL,
  type ENUM('personenwagen','camper','motor') NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB;

CREATE TABLE tariffs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  membership_price DECIMAL(8,2) NOT NULL DEFAULT 200.00,
  extra_vehicle_discount_pct DECIMAL(5,2) NOT NULL DEFAULT 15.00,
  extra_call_price DECIMAL(8,2) NOT NULL DEFAULT 80.00,
  call_cost DECIMAL(8,2) NOT NULL DEFAULT 100.00,
  vat_pct DECIMAL(4,2) NOT NULL DEFAULT 21.00,
  max_calls_per_year INT NOT NULL DEFAULT 3,
  valid_from DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  price_excl DECIMAL(8,2) NOT NULL,
  discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
  INDEX (vehicle_id, end_date)
) ENGINE=InnoDB;

CREATE TABLE calls (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subscription_id INT NOT NULL,
  mechanic_id INT NULL,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  address VARCHAR(255) NULL,
  description TEXT NOT NULL,
  status ENUM('open','aangenomen','onderweg','afgesloten','geannuleerd') NOT NULL DEFAULT 'open',
  is_extra TINYINT(1) NOT NULL DEFAULT 0,
  price_customer DECIMAL(8,2) NOT NULL DEFAULT 0,
  cost_company DECIMAL(8,2) NOT NULL,
  time_request DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  time_accepted DATETIME NULL,
  time_closed DATETIME NULL,
  FOREIGN KEY (subscription_id) REFERENCES subscriptions(id),
  FOREIGN KEY (mechanic_id) REFERENCES mechanics(id),
  INDEX (status)
) ENGINE=InnoDB;

CREATE TABLE call_returns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  call_id INT NOT NULL,
  mechanic_id INT NOT NULL,
  reason VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (call_id) REFERENCES calls(id),
  FOREIGN KEY (mechanic_id) REFERENCES mechanics(id)
) ENGINE=InnoDB;

CREATE TABLE call_closures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  call_id INT NOT NULL UNIQUE,
  picture VARCHAR(255) NOT NULL,
  signature VARCHAR(255) NOT NULL,
  closed_at DATETIME NOT NULL,
  FOREIGN KEY (call_id) REFERENCES calls(id)
) ENGINE=InnoDB;

CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  subscription_id INT NULL,
  call_id INT NULL,
  type ENUM('lidmaatschap','supplement') NOT NULL,
  amount_excl DECIMAL(8,2) NOT NULL,
  vat_pct DECIMAL(4,2) NOT NULL,
  amount_incl DECIMAL(8,2) NOT NULL,
  invoice_date DATE NOT NULL,
  paid TINYINT(1) NOT NULL DEFAULT 0,
  paid_date DATETIME NULL,
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (subscription_id) REFERENCES subscriptions(id),
  FOREIGN KEY (call_id) REFERENCES calls(id)
) ENGINE=InnoDB;

INSERT INTO tariffs (valid_from) VALUES (CURDATE());
