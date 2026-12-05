USE saferoute;

-- Extend the existing hazard report categories to include infrastructure issues.
-- Existing report rows and their statuses are preserved.
ALTER TABLE hazard_reports
  MODIFY hazard_type ENUM(
    'pothole',
    'waterlogging',
    'signal',
    'lighting',
    'cctv',
    'footpath',
    'public_space',
    'other'
  ) NOT NULL DEFAULT 'other';

-- No reports are automatically marked verified by this migration.
-- Admin review is required before records appear in Infrastructure Assessment.
