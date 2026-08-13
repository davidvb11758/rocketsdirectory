-- Rockets Directory — Supabase schema for project "rocketsdirectory"
-- Run this in the Supabase SQL Editor.
-- Schema: app_directory_dev
--
-- If you already created an older players table (p_id as PK), either drop it
-- (dev only) or run schema-migrate.sql after backing up data.

CREATE SCHEMA IF NOT EXISTS app_directory_dev;

CREATE TABLE IF NOT EXISTS app_directory_dev.players (
  p_rec_id               bigserial PRIMARY KEY,
  p_id                   varchar(10) NOT NULL,
  team                   varchar(20) NOT NULL,
  p_fname                varchar(20) NOT NULL,
  p_lname                varchar(20) NOT NULL,
  p_phone                varchar(10),
  p_email                varchar(50),
  p_dob                  date NOT NULL,
  p_handed               varchar(1),
  p_gradyear             varchar(4),
  p_grade                varchar(2),
  p_school               varchar(20),
  p_yearsclub            varchar(1),
  p_yearsschool          varchar(1),
  p_pos1                 varchar(2),
  p_pos2                 varchar(2),
  p_height               varchar(6),
  address                varchar(30),
  city                   varchar(20),
  state                  varchar(2),
  zip                    varchar(5),
  area_of_state          varchar(40),
  par1_name              varchar(20),
  par1_phone             varchar(10),
  par1_email             varchar(40) NOT NULL,
  par2_name              varchar(20),
  par2_phone             varchar(10),
  par2_email             varchar(40),
  add4_email             varchar(40),
  add5_email             varchar(40),
  activity1_desc         varchar(80),
  activity2_desc         varchar(80),
  activity3_desc         varchar(80),
  pract_w_t              varchar(10) NOT NULL,
  tourney_conflict1_desc varchar(80),
  tourney_conflict2_desc varchar(80),
  tourney_conflict3_desc varchar(80),
  tourney_conflict4_desc varchar(80),
  teamage                varchar(2),
  role                   varchar(1) NOT NULL,
  p_college_commit       varchar(40),
  status                 varchar(1) NOT NULL DEFAULT 'a',
  comments               varchar(80),
  date_created           date NOT NULL DEFAULT CURRENT_DATE,
  date_updated           date DEFAULT CURRENT_DATE,
  CONSTRAINT players_p_id_unique UNIQUE (p_id)
);

-- Keep date_updated current on every update; ensure date_created stays set.
CREATE OR REPLACE FUNCTION app_directory_dev.set_date_updated()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
  NEW.date_updated := CURRENT_DATE;
  IF NEW.date_created IS NULL THEN
    NEW.date_created := CURRENT_DATE;
  END IF;
  IF NEW.status IS NULL OR btrim(NEW.status) = '' THEN
    NEW.status := 'a';
  END IF;
  RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_players_date_updated ON app_directory_dev.players;
CREATE TRIGGER trg_players_date_updated
  BEFORE INSERT OR UPDATE ON app_directory_dev.players
  FOR EACH ROW
  EXECUTE PROCEDURE app_directory_dev.set_date_updated();

-- Expose schema to PostgREST (API).
GRANT USAGE ON SCHEMA app_directory_dev TO anon, authenticated, service_role;
GRANT SELECT, INSERT, UPDATE ON TABLE app_directory_dev.players TO service_role;
GRANT USAGE, SELECT ON SEQUENCE app_directory_dev.players_p_rec_id_seq TO service_role;
-- No DELETE grant for application roles (plugin also omits delete).

-- Row Level Security: block direct anon/authenticated access.
-- WordPress uses the service_role key server-side (bypasses RLS).
ALTER TABLE app_directory_dev.players ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS players_deny_anon ON app_directory_dev.players;
DROP POLICY IF EXISTS players_deny_authenticated ON app_directory_dev.players;

REVOKE ALL ON TABLE app_directory_dev.players FROM anon, authenticated;
GRANT SELECT, INSERT, UPDATE ON TABLE app_directory_dev.players TO service_role;
GRANT USAGE, SELECT ON SEQUENCE app_directory_dev.players_p_rec_id_seq TO service_role;

-- Dashboard → Project Settings → API → Exposed schemas must include: app_directory_dev
