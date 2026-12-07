-- Add public contact fields without breaking existing listings.
-- Dynamic ALTER statements keep this migration safe when the migration runner reapplies it.

USE rekindle;

SET @meeting_place_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'meeting_place'
);
SET @meeting_place_sql = IF(
  @meeting_place_exists = 0,
  'ALTER TABLE items ADD COLUMN meeting_place VARCHAR(255) NULL',
  'SET @contact_migration_noop = 1'
);
PREPARE meeting_place_statement FROM @meeting_place_sql;
EXECUTE meeting_place_statement;
DEALLOCATE PREPARE meeting_place_statement;

SET @contact_number_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'contact_number'
);
SET @contact_number_sql = IF(
  @contact_number_exists = 0,
  'ALTER TABLE items ADD COLUMN contact_number VARCHAR(32) NULL',
  'SET @contact_migration_noop = 1'
);
PREPARE contact_number_statement FROM @contact_number_sql;
EXECUTE contact_number_statement;
DEALLOCATE PREPARE contact_number_statement;

SET @facebook_url_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'facebook_url'
);
SET @facebook_url_sql = IF(
  @facebook_url_exists = 0,
  'ALTER TABLE items ADD COLUMN facebook_url VARCHAR(2048) NULL',
  'SET @contact_migration_noop = 1'
);
PREPARE facebook_url_statement FROM @facebook_url_sql;
EXECUTE facebook_url_statement;
DEALLOCATE PREPARE facebook_url_statement;
