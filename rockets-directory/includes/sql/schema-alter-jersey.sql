-- Add optional jersey number (p_jersey char(2)) to players. Safe to re-run.
-- A single-digit jersey is stored with a preceding blank (e.g. ' 7') by the plugin.

DO $$
BEGIN
  -- If an earlier draft created the column as "jersey", rename it.
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'app_directory' AND table_name = 'players' AND column_name = 'jersey'
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'app_directory' AND table_name = 'players' AND column_name = 'p_jersey'
  ) THEN
    ALTER TABLE app_directory.players RENAME COLUMN jersey TO p_jersey;
  END IF;
END
$$;

ALTER TABLE app_directory.players
  ADD COLUMN IF NOT EXISTS p_jersey char(2);
