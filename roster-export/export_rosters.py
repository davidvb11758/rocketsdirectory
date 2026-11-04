#!/usr/bin/env python3
"""
Export the Iowa Rockets team rosters from the Supabase players table to Excel,
laid out like IowaRocketsRostersCurrent-5-11-26.pdf.

Usage:
    python export_rosters.py                 # query Supabase, write output/IowaRocketsRostersCurrent-<M-D-YY>.xlsx
    python export_rosters.py -o my.xlsx      # choose the output file
    python export_rosters.py --from-json rows.json   # offline test using saved rows

Settings (a .env file next to this script; it takes priority over environment variables,
which are used only for settings missing from .env):
    SUPABASE_URL          https://<project>.supabase.co
    SUPABASE_SERVICE_KEY  service_role key (server-side only; never commit it)
    SUPABASE_SCHEMA       optional, default app_directory
    SUPABASE_TABLE        optional, default players

Rules (see README.md):
    * Active players only (status = 'a'); coaches (role = 'C') go in the team heading.
    * One block per team, oldest age group first (18R, 18-1, 17R, ...).
    * Players sorted by jersey number; players with no jersey are listed last by name.
"""

import argparse
import datetime
import json
import os
import re
import sys
from pathlib import Path

import requests
from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.worksheet.pagebreak import Break

HERE = Path(__file__).resolve().parent

COLUMNS = ["Jersey", "Name", "Position", "Year", "College"]
COLUMN_WIDTHS = [8, 26, 14, 8, 36]

# Position codes stored by the plugin -> text used on the printed roster.
POSITION_LABELS = {"S": "Setter", "MH": "MB"}

# Page layout: team blocks are kept together on a printed page.
ROWS_PER_PAGE = 52

SELECT = (
    "team,role,status,p_fname,p_lname,p_jersey,p_pos1,p_pos2,p_gradyear,p_college_commit"
)

# --- styling taken from the PDF ------------------------------------------------
GRAY = PatternFill("solid", fgColor="D9D9D9")
BLUE = PatternFill("solid", fgColor="DDF0FB")
THIN = Side(style="thin", color="000000")
BOX = Border(left=THIN, right=THIN, top=THIN, bottom=THIN)
TITLE_FONT = Font(name="Georgia", size=16, bold=True)
TEAM_FONT = Font(name="Arial", size=13, bold=True)
HEAD_FONT = Font(name="Arial", size=11, bold=True)
BODY_FONT = Font(name="Arial", size=10)


# --- settings ------------------------------------------------------------------
def load_settings():
    values = {}
    env_file = HERE / ".env"
    if env_file.exists():
        for line in env_file.read_text(encoding="utf-8").splitlines():
            line = line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue
            key, _, val = line.partition("=")
            values[key.strip()] = val.strip().strip('"').strip("'")
    # .env wins; environment variables are only a fallback for keys missing from .env
    for key in ("SUPABASE_URL", "SUPABASE_SERVICE_KEY", "SUPABASE_SCHEMA", "SUPABASE_TABLE"):
        if not values.get(key) and os.environ.get(key):
            values[key] = os.environ[key]
    values.setdefault("SUPABASE_SCHEMA", "app_directory")
    values.setdefault("SUPABASE_TABLE", "players")
    return values


# --- data ----------------------------------------------------------------------
def fetch_rows(settings):
    missing = [k for k in ("SUPABASE_URL", "SUPABASE_SERVICE_KEY") if not settings.get(k)]
    if missing:
        sys.exit(
            "Missing %s. Put them in %s or set them as environment variables."
            % (", ".join(missing), HERE / ".env")
        )

    url = "%s/rest/v1/%s" % (settings["SUPABASE_URL"].rstrip("/"), settings["SUPABASE_TABLE"])
    headers = {
        "apikey": settings["SUPABASE_SERVICE_KEY"],
        "Authorization": "Bearer " + settings["SUPABASE_SERVICE_KEY"],
        "Accept": "application/json",
        "Accept-Profile": settings["SUPABASE_SCHEMA"],
    }
    rows, page, size = [], 0, 1000
    while True:
        params = {
            "select": SELECT,
            "status": "eq.a",
            "order": "team.asc,p_lname.asc,p_fname.asc",
            "limit": str(size),
            "offset": str(page * size),
        }
        resp = requests.get(url, headers=headers, params=params, timeout=60)
        if resp.status_code != 200:
            sys.exit("Supabase request failed (%s): %s" % (resp.status_code, resp.text[:300]))
        batch = resp.json()
        rows.extend(batch)
        if len(batch) < size:
            return rows
        page += 1


# --- helpers -------------------------------------------------------------------
def clean(value):
    return re.sub(r"\s+", " ", str(value or "")).strip()


def nice_name(value):
    """Title-case a name but keep existing mixed case (McConnaha, O'Brien)."""
    value = clean(value)
    return value.title() if value and (value.islower() or value.isupper()) else value


def full_name(row):
    return " ".join(p for p in (nice_name(row.get("p_fname")), nice_name(row.get("p_lname"))) if p)


def position_text(row):
    parts = []
    for key in ("p_pos1", "p_pos2"):
        code = clean(row.get(key))
        if code:
            parts.append(POSITION_LABELS.get(code.upper(), code))
    return "/".join(parts)


def team_sort_key(team):
    """18R, 18-1, 17R, 17-1, 16R, 16-1, 16B, ... : age descending, then R, -1, B, other."""
    m = re.match(r"(\d+)\s*(.*)$", team)
    age, suffix = (int(m.group(1)), m.group(2).upper()) if m else (0, team.upper())
    rank = {"R": 0, "-1": 1, "B": 2}.get(suffix, 3)
    return (-age, rank, suffix)


def team_title(team):
    """'16B' -> 'Iowa Rockets 16 Black'; anything else is used as stored."""
    m = re.match(r"^(\d+)B$", team, re.IGNORECASE)
    label = "%s Black" % m.group(1) if m else team
    return "Iowa Rockets " + label


def jersey_sort_key(player):
    jersey = player["jersey"]
    return (0, int(jersey), player["name"].lower()) if jersey.isdigit() else (1, 0, player["name"].lower())


def build_teams(rows):
    teams = {}
    for row in rows:
        if clean(row.get("status")).lower() != "a":
            continue
        team = clean(row.get("team"))
        if not team:
            continue
        entry = teams.setdefault(team, {"coaches": [], "players": []})
        name = full_name(row)
        if clean(row.get("role")).upper() == "C":
            entry["coaches"].append(name)
            continue
        entry["players"].append(
            {
                "jersey": clean(row.get("p_jersey")),
                "name": name,
                "position": position_text(row),
                "year": clean(row.get("p_gradyear")),
                "college": clean(row.get("p_college_commit")),
            }
        )
    for entry in teams.values():
        entry["players"].sort(key=jersey_sort_key)
        entry["coaches"].sort(key=str.lower)
    return dict(sorted(teams.items(), key=lambda kv: team_sort_key(kv[0])))


# --- workbook ------------------------------------------------------------------
def write_workbook(teams, path):
    wb = Workbook()
    ws = wb.active
    ws.title = "Rosters"

    for i, width in enumerate(COLUMN_WIDTHS, start=1):
        ws.column_dimensions[chr(64 + i)].width = width

    year = datetime.date.today().year
    first_years = [p["year"] for t in teams.values() for p in t["players"] if p["year"].isdigit()]
    if first_years:
        year = min(int(y) for y in first_years)

    ws.append(["", "Iowa Rockets %d Team Rosters" % year, "", "", ""])
    for cell in ws[1]:
        cell.fill = GRAY
    ws["B1"].font = TITLE_FONT
    ws.row_dimensions[1].height = 26
    ws.append([])

    page_rows = 2
    for team, entry in teams.items():
        block = 3 + max(len(entry["players"]), 1)  # heading, column header, rows, spacer
        if page_rows + block > ROWS_PER_PAGE and page_rows > 2:
            ws.row_breaks.append(Break(id=ws.max_row))
            page_rows = 0
        page_rows += block

        title = team_title(team)
        if entry["coaches"]:
            title += " – " + " & ".join(entry["coaches"])
        ws.append([title])
        ws.cell(row=ws.max_row, column=1).font = TEAM_FONT

        ws.append(COLUMNS)
        head_row = ws.max_row
        for col in range(1, 6):
            cell = ws.cell(row=head_row, column=col)
            cell.font = HEAD_FONT
            cell.fill = BLUE
            cell.border = BOX
            cell.alignment = Alignment(horizontal="center" if col == 1 else "left")

        for n, p in enumerate(entry["players"]):
            jersey = int(p["jersey"]) if p["jersey"].isdigit() else p["jersey"]
            year_val = int(p["year"]) if p["year"].isdigit() else p["year"]
            ws.append([jersey, p["name"], p["position"], year_val, p["college"]])
            for col in range(1, 6):
                cell = ws.cell(row=ws.max_row, column=col)
                cell.font = BODY_FONT
                cell.border = BOX
                cell.alignment = Alignment(
                    horizontal="center" if col == 1 else "left", vertical="center"
                )
                if n % 2 == 0:
                    cell.fill = BLUE
        ws.append([])

    ws.page_setup.orientation = "portrait"
    ws.page_setup.fitToWidth = 1
    ws.page_setup.fitToHeight = 0
    ws.sheet_properties.pageSetUpPr.fitToPage = True
    ws.print_options.horizontalCentered = True
    wb.save(path)


# --- main ----------------------------------------------------------------------
def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("-o", "--output", help="output .xlsx path")
    parser.add_argument("--from-json", help="read player rows from a JSON file instead of Supabase")
    args = parser.parse_args()

    if args.from_json:
        rows = json.loads(Path(args.from_json).read_text(encoding="utf-8"))
    else:
        rows = fetch_rows(load_settings())

    teams = build_teams(rows)
    if not teams:
        sys.exit("No active players found.")

    if args.output:
        out = Path(args.output)
    else:
        today = datetime.date.today()
        out = HERE / "output" / ("IowaRocketsRostersCurrent-%d-%d-%s.xlsx" % (today.month, today.day, today.strftime("%y")))
    out.parent.mkdir(parents=True, exist_ok=True)
    write_workbook(teams, out)

    players = sum(len(t["players"]) for t in teams.values())
    print("Wrote %s (%d teams, %d players)" % (out, len(teams), players))


if __name__ == "__main__":
    main()
