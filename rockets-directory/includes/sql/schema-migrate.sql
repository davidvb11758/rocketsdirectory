-- Migrate an existing app_directory_dev.players table from p_id PK → p_rec_id PK.
-- Backup data before running. Intended for early/dev installs of the old schema.

-- 1) Add sequential record id if missing.
ALTER TABLE app_directory_dev.players
  ADD COLUMN IF NOT EXISTS p_rec_id bigint;

-- Backfill any nulls, then attach identity/sequence as PK.
DO $$
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'app_directory_dev' AND table_name = 'players' AND column_name = 'p_rec_id'
  ) AND EXISTS (
    SELECT 1 FROM app_directory_dev.players WHERE p_rec_id IS NULL LIMIT 1
  ) THEN
    CREATE SEQUENCE IF NOT EXISTS app_directory_dev.players_p_rec_id_seq;
    UPDATE app_directory_dev.players
    SET p_rec_id = nextval('app_directory_dev.players_p_rec_id_seq')
    WHERE p_rec_id IS NULL;
  END IF;
END $$;

-- Drop old PK on p_id if present.
ALTER TABLE app_directory_dev.players DROP CONSTRAINT IF EXISTS players_pkey;

-- Ensure p_rec_id is NOT NULL + default sequence, then PK.
CREATE SEQUENCE IF NOT EXISTS app_directory_dev.players_p_rec_id_seq;
SELECT setval(
  'app_directory_dev.players_p_rec_id_seq',
  GREATEST(
    (SELECT COALESCE(MAX(p_rec_id), 0) FROM app_directory_dev.players),
    1
  )
);
ALTER TABLE app_directory_dev.players
  ALTER COLUMN p_rec_id SET DEFAULT nextval('app_directory_dev.players_p_rec_id_seq'),
  ALTER COLUMN p_rec_id SET NOT NULL;

ALTER SEQUENCE app_directory_dev.players_p_rec_id_seq OWNED BY app_directory_dev.players.p_rec_id;

ALTER TABLE app_directory_dev.players
  ADD CONSTRAINT players_pkey PRIMARY KEY (p_rec_id);

-- Unique business key on p_id.
ALTER TABLE app_directory_dev.players DROP CONSTRAINT IF EXISTS players_p_id_unique;
ALTER TABLE app_directory_dev.players ADD CONSTRAINT players_p_id_unique UNIQUE (p_id);

-- NOT NULL columns (set placeholders where needed before constraining).
UPDATE app_directory_dev.players SET team = COALESCE(NULLIF(btrim(team), ''), 'UNKNOWN') WHERE team IS NULL OR btrim(team) = '';
UPDATE app_directory_dev.players SET p_fname = COALESCE(NULLIF(btrim(p_fname), ''), 'UNKNOWN') WHERE p_fname IS NULL OR btrim(p_fname) = '';
UPDATE app_directory_dev.players SET p_lname = COALESCE(NULLIF(btrim(p_lname), ''), 'UNKNOWN') WHERE p_lname IS NULL OR btrim(p_lname) = '';
UPDATE app_directory_dev.players SET p_dob = COALESCE(p_dob, CURRENT_DATE) WHERE p_dob IS NULL;
UPDATE app_directory_dev.players SET par1_email = COALESCE(NULLIF(btrim(par1_email), ''), 'unknown@example.com') WHERE par1_email IS NULL OR btrim(par1_email) = '';
UPDATE app_directory_dev.players SET role = COALESCE(NULLIF(btrim(role), ''), 'p') WHERE role IS NULL OR btrim(role) = '';
UPDATE app_directory_dev.players SET status = COALESCE(NULLIF(btrim(status), ''), 'a') WHERE status IS NULL OR btrim(status) = '';
UPDATE app_directory_dev.players SET date_created = COALESCE(date_created, CURRENT_DATE) WHERE date_created IS NULL;

ALTER TABLE app_directory_dev.players
  ALTER COLUMN p_id SET NOT NULL,
  ALTER COLUMN team SET NOT NULL,
  ALTER COLUMN p_fname SET NOT NULL,
  ALTER COLUMN p_lname SET NOT NULL,
  ALTER COLUMN p_dob SET NOT NULL,
  ALTER COLUMN par1_email SET NOT NULL,
  ALTER COLUMN role SET NOT NULL,
  ALTER COLUMN status SET NOT NULL,
  ALTER COLUMN status SET DEFAULT 'a',
  ALTER COLUMN date_created SET NOT NULL,
  ALTER COLUMN date_created SET DEFAULT CURRENT_DATE;

ALTER TABLE app_directory_dev.players
  ALTER COLUMN p_id TYPE varchar(10);

-- Later adjustments: area_of_state length + pract_w_t required.
ALTER TABLE app_directory_dev.players
  ALTER COLUMN area_of_state TYPE varchar(40);

UPDATE app_directory_dev.players
SET pract_w_t = 'E'
WHERE pract_w_t IS NULL OR btrim(pract_w_t) = '';

ALTER TABLE app_directory_dev.players
  ALTER COLUMN pract_w_t SET NOT NULL;

GRANT USAGE, SELECT ON SEQUENCE app_directory_dev.players_p_rec_id_seq TO service_role;
