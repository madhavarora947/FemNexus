CREATE DATABASE IF NOT EXISTS saferoute CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saferoute;

CREATE TABLE IF NOT EXISTS hazard_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  location_name VARCHAR(150) NOT NULL,
  hazard_type ENUM('pothole','waterlogging','signal','lighting','other') NOT NULL DEFAULT 'other',
  description VARCHAR(1000) NOT NULL DEFAULT '',
  status ENUM('unverified','verified','resolved','rejected') NOT NULL DEFAULT 'unverified',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_hazard_created (created_at),
  INDEX idx_hazard_location (location_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS facilities (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  facility_type VARCHAR(60) NOT NULL,
  area_name VARCHAR(150) NOT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  phone VARCHAR(40) NULL,
  source_note VARCHAR(255) NOT NULL DEFAULT 'Example seed record; verify before use',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS risk_assessments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  location_name VARCHAR(150) NOT NULL,
  risk_score TINYINT UNSIGNED NULL,
  risk_level VARCHAR(40) NOT NULL,
  evidence_json JSON NOT NULL,
  model_type VARCHAR(80) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_risk_created (created_at),
  INDEX idx_risk_location (location_name)
) ENGINE=InnoDB;

INSERT INTO facilities (name, facility_type, area_name, latitude, longitude, source_note)
SELECT 'Example hospital record - replace with verified data', 'hospital', 'Chandigarh / Mohali', NULL, NULL, 'Seed placeholder; not a confirmed facility listing'
WHERE NOT EXISTS (SELECT 1 FROM facilities);


CREATE TABLE IF NOT EXISTS website_reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rating TINYINT UNSIGNED NOT NULL,
  message VARCHAR(300) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_website_reviews_created (created_at),
  CONSTRAINT chk_website_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;
