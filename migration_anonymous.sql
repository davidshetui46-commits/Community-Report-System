-- Migration: allow reports without a citizen account (free / anonymous reporting)
-- Run this ONCE on an existing "community-reporting" database.
-- Skip this file if you are creating the database fresh from database.sql.

-- 1. Drop the old NOT NULL foreign key on reports.user_id and make it optional
ALTER TABLE reports DROP FOREIGN KEY reports_ibfk_1;

ALTER TABLE reports
    MODIFY user_id INT NULL;

ALTER TABLE reports
    ADD COLUMN reference_code VARCHAR(20) NULL AFTER user_id,
    ADD COLUMN reporter_name VARCHAR(100) NULL AFTER reference_code,
    ADD COLUMN reporter_phone VARCHAR(20) NULL AFTER reporter_name;

-- Give existing reports a reference code based on their id
UPDATE reports
SET reference_code = CONCAT('CRS-', LPAD(id, 6, '0'))
WHERE reference_code IS NULL;

ALTER TABLE reports
    MODIFY reference_code VARCHAR(20) NOT NULL,
    ADD UNIQUE KEY uniq_reference_code (reference_code);

ALTER TABLE reports
    ADD CONSTRAINT reports_user_fk
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- 2. Allow feedback from anonymous citizens
ALTER TABLE feedback DROP FOREIGN KEY feedback_ibfk_2;

ALTER TABLE feedback
    MODIFY user_id INT NULL;

ALTER TABLE feedback
    ADD CONSTRAINT feedback_user_fk
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- NOTE: If the foreign key names above differ on your server, look them up with:
--   SHOW CREATE TABLE reports;
--   SHOW CREATE TABLE feedback;
-- and adjust the DROP FOREIGN KEY lines accordingly.
