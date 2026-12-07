-- DIU To-Let database schema (MySQL / MariaDB)
-- Create the database first:  CREATE DATABASE tolet_db CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NULL,
    role ENUM('tenant', 'owner', 'admin') NOT NULL DEFAULT 'tenant',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    listing_type ENUM('ROOM', 'FLAT', 'SEAT') NOT NULL,
    area VARCHAR(60) NOT NULL,
    address VARCHAR(200) NOT NULL,
    monthly_rent INT NOT NULL,
    available_seats INT NOT NULL DEFAULT 1,
    distance_km DECIMAL(5,1) NOT NULL DEFAULT 1.0,
    gender_preference ENUM('ANY', 'MALE', 'FEMALE') NOT NULL DEFAULT 'ANY',
    furnished TINYINT(1) NOT NULL DEFAULT 0,
    wifi TINYINT(1) NOT NULL DEFAULT 0,
    meal_included TINYINT(1) NOT NULL DEFAULT 0,
    attached_bath TINYINT(1) NOT NULL DEFAULT 0,
    available_from DATE NOT NULL,
    image_url VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    average_rating DECIMAL(3,2) NULL,
    review_count INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (owner_id) REFERENCES users(id),
    INDEX idx_search (is_active, area, listing_type, monthly_rent)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rental_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id INT NOT NULL,
    tenant_id INT NOT NULL,
    message VARCHAR(500) NULL,
    status ENUM('PENDING', 'ACCEPTED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    created_at DATETIME NOT NULL,
    decided_at DATETIME NULL,
    FOREIGN KEY (listing_id) REFERENCES listings(id),
    FOREIGN KEY (tenant_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Dual reviews: the tenant rates the place, the owner rates the tenant
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    listing_id INT NOT NULL,
    review_type ENUM('TENANT_REVIEWS_LISTING', 'OWNER_REVIEWS_TENANT') NOT NULL,
    reviewer_id INT NOT NULL,
    reviewee_id INT NOT NULL,
    rating TINYINT NOT NULL,
    comment VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_review (request_id, review_type),
    FOREIGN KEY (request_id) REFERENCES rental_requests(id),
    FOREIGN KEY (listing_id) REFERENCES listings(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id),
    FOREIGN KEY (reviewee_id) REFERENCES users(id)
) ENGINE=InnoDB
