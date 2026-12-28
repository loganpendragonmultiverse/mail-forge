ALTER TABLE users
  ADD COLUMN verification_credits INT UNSIGNED NOT NULL DEFAULT 0 AFTER credits;

ALTER TABLE jobs
  ADD COLUMN verification_tier ENUM('hygiene','full') NOT NULL DEFAULT 'hygiene' AFTER name,
  ADD COLUMN provider_file_id VARCHAR(80) NULL AFTER summary_json,
  ADD COLUMN provider_status VARCHAR(40) NULL AFTER provider_file_id,
  ADD COLUMN provider_checked_at DATETIME NULL AFTER provider_status;

ALTER TABLE validation_results
  ADD COLUMN verification_tier ENUM('hygiene','full') NOT NULL DEFAULT 'hygiene' AFTER user_id;

CREATE TABLE verification_credit_ledger (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  amount INT NOT NULL,
  kind ENUM('purchase','usage','refund','adjustment') NOT NULL,
  reference_type VARCHAR(40) NULL,
  reference_id VARCHAR(190) NULL,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_verification_ledger_user(user_id,created_at),
  CONSTRAINT fk_verification_ledger_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE provider_usage (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NULL,
  result_id BIGINT UNSIGNED NULL,
  job_item_id BIGINT UNSIGNED NULL,
  provider VARCHAR(40) NOT NULL DEFAULT 'millionverifier',
  email_hash CHAR(64) NOT NULL,
  provider_result VARCHAR(40) NULL,
  provider_subresult VARCHAR(80) NULL,
  provider_credits INT NULL,
  execution_ms INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_provider_usage_user(user_id,created_at),
  INDEX idx_provider_usage_job(job_id),
  CONSTRAINT fk_provider_usage_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_provider_usage_job FOREIGN KEY(job_id) REFERENCES jobs(id) ON DELETE SET NULL,
  CONSTRAINT fk_provider_usage_result FOREIGN KEY(result_id) REFERENCES validation_results(id) ON DELETE SET NULL,
  CONSTRAINT fk_provider_usage_item FOREIGN KEY(job_item_id) REFERENCES job_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
