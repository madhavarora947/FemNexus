USE saferoute;

-- Adds optional evidence attachment storage to community hazard reports.
ALTER TABLE hazard_reports ADD COLUMN attachment_path VARCHAR(255) NULL AFTER status;

-- Ensure the existing infrastructure categories are supported.
ALTER TABLE hazard_reports MODIFY hazard_type ENUM('pothole','waterlogging','signal','lighting','cctv','footpath','public_space','other') NOT NULL DEFAULT 'other';
