-- Apply if players table already exists.
-- Widens activity / tournament conflict / comments fields and adds p_college_commit.
-- Safe to re-run.
--
-- Default target schema below is app_directory.
-- For production, replace app_directory with app_directory before running.

ALTER TABLE app_directory.players
  ALTER COLUMN activity1_desc TYPE varchar(80),
  ALTER COLUMN activity2_desc TYPE varchar(80),
  ALTER COLUMN activity3_desc TYPE varchar(80),
  ALTER COLUMN tourney_conflict1_desc TYPE varchar(80),
  ALTER COLUMN tourney_conflict2_desc TYPE varchar(80),
  ALTER COLUMN tourney_conflict3_desc TYPE varchar(80),
  ALTER COLUMN tourney_conflict4_desc TYPE varchar(80),
  ALTER COLUMN comments TYPE varchar(80);

ALTER TABLE app_directory.players
  ADD COLUMN IF NOT EXISTS p_college_commit varchar(40);
