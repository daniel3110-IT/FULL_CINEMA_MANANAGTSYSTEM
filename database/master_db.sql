-- CINEHAUS master_db.sql - clean schema orchestrator (wave refactor_media_data_separation)
-- DDL + system lookups ONLY. Zero demo/test rows (they live in dev_and_test/demo_data/sql).
-- Run from the REPO ROOT as a privileged user (DDL):
--   mariadb -u root < database/master_db.sql
-- Relative SOURCE paths resolve against the invocation directory.

SOURCE database/schema/01_master_schema_part001.sql;
SOURCE database/schema/01_master_schema_part002.sql;
SOURCE database/schema/01_master_schema_part003.sql;
SOURCE database/schema/01_master_schema_part004.sql;
SOURCE database/schema/01_master_schema_part005.sql;
SOURCE database/schema/01_master_schema_part006.sql;
SOURCE database/schema/01_master_schema_part007.sql;
SOURCE database/schema/01_master_schema_part008.sql;
SOURCE database/schema/01_master_schema_part009.sql;
SOURCE database/schema/01_master_schema_part010.sql;
SOURCE database/schema/01_master_schema_part011.sql;
SOURCE database/schema/99_modules_table.sql;

