-- phpMyAdmin Designer layout for the OJT system.
--
-- Run this on the new laptop if the ERD opens but the tables are not arranged.
-- This stores the visual table coordinates in phpMyAdmin's configuration
-- database. It does not change application data in the ojt_final database.

CREATE DATABASE IF NOT EXISTS `phpmyadmin`
    DEFAULT CHARACTER SET utf8mb3
    COLLATE utf8mb3_bin;

USE `phpmyadmin`;

CREATE TABLE IF NOT EXISTS `pma__pdf_pages` (
  `db_name` varchar(64) COLLATE utf8mb3_bin NOT NULL DEFAULT '',
  `page_nr` int unsigned NOT NULL AUTO_INCREMENT,
  `page_descr` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`page_nr`),
  KEY `db_name` (`db_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_bin COMMENT='PDF relation pages for phpMyAdmin';

CREATE TABLE IF NOT EXISTS `pma__table_coords` (
  `db_name` varchar(64) COLLATE utf8mb3_bin NOT NULL DEFAULT '',
  `table_name` varchar(64) COLLATE utf8mb3_bin NOT NULL DEFAULT '',
  `pdf_page_number` int NOT NULL DEFAULT '0',
  `x` float unsigned NOT NULL DEFAULT '0',
  `y` float unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`db_name`,`table_name`,`pdf_page_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_bin COMMENT='Table coordinates for phpMyAdmin PDF output';

CREATE TABLE IF NOT EXISTS `pma__designer_settings` (
  `username` varchar(64) COLLATE utf8mb3_bin NOT NULL,
  `settings_data` text COLLATE utf8mb3_bin NOT NULL,
  PRIMARY KEY (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_bin COMMENT='Settings related to Designer';

INSERT INTO `pma__pdf_pages` (`db_name`, `page_descr`)
SELECT 'ojt_final', 'ojt_final'
WHERE NOT EXISTS (
    SELECT 1
    FROM `pma__pdf_pages`
    WHERE `db_name` = 'ojt_final'
      AND `page_descr` = 'ojt_final'
);

SET @ojt_erd_page := (
    SELECT `page_nr`
    FROM `pma__pdf_pages`
    WHERE `db_name` = 'ojt_final'
      AND `page_descr` = 'ojt_final'
    ORDER BY `page_nr`
    LIMIT 1
);

DELETE FROM `pma__table_coords`
WHERE `db_name` = 'ojt_final'
  AND `pdf_page_number` = @ojt_erd_page;

INSERT INTO `pma__table_coords` (`db_name`, `table_name`, `pdf_page_number`, `x`, `y`) VALUES
    ('ojt_final', 'users', @ojt_erd_page, 40, 240),
    ('ojt_final', 'daily_logs', @ojt_erd_page, 520, 20),
    ('ojt_final', 'activity_sessions', @ojt_erd_page, 520, 470),
    ('ojt_final', 'audit_logs', @ojt_erd_page, 1040, 20),
    ('ojt_final', 'notifications', @ojt_erd_page, 1040, 330),
    ('ojt_final', 'password_resets', @ojt_erd_page, 1040, 660);

INSERT INTO `pma__designer_settings` (`username`, `settings_data`)
VALUES ('root', '{"relation_lines":"true","snap_to_grid":"off","angular_direct":"direct","full_screen":"off"}')
ON DUPLICATE KEY UPDATE `settings_data` = VALUES(`settings_data`);

