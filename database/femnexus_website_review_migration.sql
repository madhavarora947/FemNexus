USE saferoute;
CREATE TABLE IF NOT EXISTS website_reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rating TINYINT UNSIGNED NOT NULL,
  message VARCHAR(300) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_website_reviews_created (created_at),
  CONSTRAINT chk_website_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;
