-- Apply if players table already exists (from earlier plugin versions).
-- Safe to re-run.

ALTER TABLE app_directory_dev.players
  ALTER COLUMN area_of_state TYPE varchar(40);

UPDATE app_directory_dev.players
SET pract_w_t = 'E'
WHERE pract_w_t IS NULL OR btrim(pract_w_t) = '';

ALTER TABLE app_directory_dev.players
  ALTER COLUMN pract_w_t SET NOT NULL;
