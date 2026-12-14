-- Student cameras stay off until teacher enables policy (web + Android read this flag).
ALTER TABLE `live_class_history`
  ADD COLUMN `students_camera_allowed` TINYINT(1) NOT NULL DEFAULT 0;
