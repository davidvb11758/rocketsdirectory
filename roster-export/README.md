# Roster export (Excel)

Builds `IowaRocketsRostersCurrent-<M-D-YY>.xlsx` from the Supabase `players` table, laid out like
`IowaRocketsRostersCurrent-5-11-26.pdf`: a gray title row, then one block per team
(`Iowa Rockets 18R – Coach & Coach`) with Jersey / Name / Position / Year / College.

## One-time setup

```
pip install -r roster-export/requirements.txt
```

Create `roster-export/.env` (git-ignored — never commit it):

```
SUPABASE_URL=https://<your-project>.supabase.co
SUPABASE_SERVICE_KEY=<service_role key>
# optional
SUPABASE_SCHEMA=app_directory
SUPABASE_TABLE=players
```

Use the same URL, schema and service-role key as the WordPress plugin settings
(WP Admin → Settings → Rockets Directory). Values in `.env` take priority; environment variables of
the same names are used only for settings missing from `.env`.

## Every couple of weeks

```
python roster-export/export_rosters.py
```

The file is written to `roster-export/output/` (git-ignored). Use `-o some.xlsx` to pick a path.

## What goes where

| Column / item | Source |
|---|---|
| Team block, order | `team`; oldest age first, within an age `R`, `-1`, `B` (Black), then others |
| Coaches in the team heading | active rows with `role = 'C'` on that team |
| Jersey | `p_jersey` (players sorted by jersey; no jersey = listed last by name) |
| Name | `p_fname` + `p_lname` (all-caps / all-lower names are title-cased) |
| Position | `p_pos1/p_pos2`; `S` prints as `Setter`, `MH` as `MB` |
| Year | `p_gradyear` |
| College | `p_college_commit` |

Only `status = 'a'` rows are exported. To change position wording, team naming or styling,
edit the constants at the top of `export_rosters.py`.

Offline test: `python roster-export/export_rosters.py --from-json rows.json -o test.xlsx`.
