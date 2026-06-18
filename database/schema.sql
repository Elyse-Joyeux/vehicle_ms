CREATE DATABASE IF NOT EXISTS magerwa_vts
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE magerwa_vts;

CREATE TABLE IF NOT EXISTS admins (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    names           VARCHAR(150) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    phone           VARCHAR(20)  NOT NULL,
    national_id     VARCHAR(20)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_tokens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NOT NULL,
    token       VARCHAR(64)  NOT NULL UNIQUE,
    expires_at  DATETIME     NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clients (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    names           VARCHAR(150) NOT NULL,
    national_id     VARCHAR(20)  NOT NULL UNIQUE,
    telephone       VARCHAR(20)  NOT NULL,
    address         TEXT         NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vehicles (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chassis_number      VARCHAR(50)  NOT NULL UNIQUE,
    manufacturer        VARCHAR(100) NOT NULL,
    manufacture_year    SMALLINT UNSIGNED NOT NULL,
    price               DECIMAL(15, 2) NOT NULL,
    model_name          VARCHAR(100) NOT NULL,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vehicle_assignments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    client_id       INT UNSIGNED NOT NULL,
    plate_number    VARCHAR(20)  NOT NULL UNIQUE,
    assigned_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_vehicle_client (vehicle_id, client_id)
) ENGINE=InnoDB;

CREATE INDEX idx_assignments_assigned_at ON vehicle_assignments(assigned_at DESC);
CREATE INDEX idx_clients_names ON clients(names);
CREATE INDEX idx_vehicles_chassis ON vehicles(chassis_number);
