-- Run once on MySQL/MariaDB so students receive the passcode for each new Zoom session.
-- If the column already exists, skip this migration.

ALTER TABLE `live_class_history`
  ADD COLUMN `zoom_passcode` VARCHAR(64) NULL DEFAULT NULL;
