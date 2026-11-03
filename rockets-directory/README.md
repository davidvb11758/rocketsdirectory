# Rockets Directory (WordPress + Supabase)

Player create/edit forms for the **rocketsdirectory** Supabase project. Schema: **`app_directory`**.

## Requirements

- WordPress 6+ (GeneratePress / GenerateBlocks compatible)
- PHP 7.4+
- Supabase project `rocketsdirectory` with schema `app_directory` exposed to the API

## Install

1. Copy the `rockets-directory` folder into `wp-content/plugins/`.
2. Activate **Rockets Directory** in WordPress Admin → Plugins.
3. In Supabase SQL Editor, run [`includes/sql/schema.sql`](includes/sql/schema.sql).  
   If you already created the older table (`p_id` as PK), back up data and run [`includes/sql/schema-migrate.sql`](includes/sql/schema-migrate.sql) instead (or drop and recreate in a fresh/dev project).
4. In Supabase → **Project Settings → API → Exposed schemas**, add `app_directory` (keep `public` if needed).
5. In WordPress → **Rockets Directory → Settings**, enter:
   - **Supabase URL** (e.g. `https://xxxx.supabase.co`)
   - **Service role key** (server-side only; never put this in page content or JS)
   - Schema: `app_directory`, Table: `players`
6. Create a GeneratePress page, require login (or rely on the shortcode’s login prompt), and add:

```
[rockets_directory]
```

## User flow

1. Logged-in user chooses **Create New Player/Coach**, **Edit Player/Coach**, or **Find / View Players**.
2. **Create:** enter First name, Last name, DOB → plugin generates Player ID (`FFLLMMDD`, uppercase) → full form → Save.
3. **Edit:** enter Player ID → load form → Save.
4. **Find / View:** filter by one of First name, Last name, Team, or Area of state → tap a result for read-only details (active `status = a` only).
5. Records cannot be deleted from the plugin.

**Admins only:** **Rockets Directory → Conflicts Report** — select one or more teams and download a CSV of practice/activity/conflict fields for active players.

Player ID formula: first 2 letters of first name + first 2 of last name + month/day from DOB with leading zeros (case-insensitive). Example: Jane Doe, Jan 5 → `JADO0105`.

### Keys and required fields

| Column | Rule |
|--------|------|
| `p_rec_id` | Sequential primary key (database-assigned). Read-only in the UI. |
| `p_id` | Unique business ID for the person/team row. Not the PK. |
| `team`, `p_fname`, `p_lname`, `p_dob`, `par1_email`, `role`, `status`, `pract_w_t` | Required (NOT NULL). |
| `status` | Defaults to `a` (active); not shown on the form. |
| `date_created` | Required; set automatically on create. |
| `area_of_state` | `varchar(40)`. |

Lookup/edit still uses **Player ID** (`p_id`). Users do not enter `p_rec_id`.

## Architecture

| Layer | Role |
|-------|------|
| Templates + `assets/` | UI (shortcode screens, responsive CSS/JS) |
| `includes/class-ajax.php` | Auth (logged-in + nonce) and request routing |
| `includes/db/` | Supabase PostgREST client + players repository |

All database calls use the **service role** key from PHP. Row Level Security is enabled on `app_directory.players` with no policies for `anon`/`authenticated`, so direct public API access is blocked.

## Multi-team Player ID (admin hack)

Regular users never see `-1` / `-2`. Because `p_id` is unique, a second team row needs its own `p_rec_id` and a distinct `p_id`:

1. Insert/duplicate the row in Supabase (new `p_rec_id` is assigned automatically).
2. Set that row’s `p_id` to `BASE-1` or `BASE-2` (e.g. `JADO0105-1`).
3. To edit that row later, type the full Player ID (including suffix) on the Edit Player screen.

## Future enhancements

- Stronger field validation
- Optional delete (still disabled)

## Uninstall

Deactivating does not remove Supabase data. Uninstalling the plugin deletes the WordPress options (`rockets_directory_settings`) only.
