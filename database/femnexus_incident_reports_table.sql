-- FeMnexus: dedicated table for user-submitted incident / mishappening reports
-- Run this script in phpMyAdmin after selecting the saferoute database.

CREATE TABLE IF NOT EXISTS incident_reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reporter_name VARCHAR(120) NOT NULL,
    location_name VARCHAR(200) NOT NULL,
    incident_type VARCHAR(60) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('pending_review', 'verified', 'rejected') NOT NULL DEFAULT 'pending_review',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_incident_reports_created_at (created_at),
    INDEX idx_incident_reports_status (status),
    INDEX idx_incident_reports_type (incident_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
