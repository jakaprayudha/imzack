#!/usr/bin/env python3
"""
Refresh assets/js/publications-data.js from Google Scholar, and
assets/js/sinta-data.js from SINTA (Kemdiktisaintek).

Run by .github/workflows/update-publications.yml every week, or by hand:

    python3 scripts/update_publications.py

Standard library only. The file is rewritten only when the data actually
changed, and never when the fetch looks broken (blocked, empty, or far fewer
rows than before), so a bad run can't wipe the list on the site.
"""

from __future__ import annotations

import html
import json
import re
import sys
import time
import urllib.request
from datetime import date
from html.parser import HTMLParser
from pathlib import Path

SCHOLAR_USER = "ILZ-VPEAAAAJ"
BASE = "https://scholar.google.co.id"
PROFILE_URL = f"{BASE}/citations?user={SCHOLAR_USER}&hl=id"
ROOT = Path(__file__).resolve().parent.parent
OUTPUT = ROOT / "assets/js/publications-data.js"
SINTA_OUTPUT = ROOT / "assets/js/sinta-data.js"
SINTA_ID = "6087041"
SINTA_SEARCH_URL = "https://sinta.kemdiktisaintek.go.id/authors/?q=jaka%20prayudha"

# Scholar entries hidden from the site (by citation id):
# duplicates of another entry, or a paper by a different author.
EXCLUDE = {
    "cFHS6HbyZ2cC": "duplicate of RSA simpan pinjam (SAINTIKOM 2019)",
    "9yKSN-GCB0IC": "duplicate of pendeteksi dehidrasi (SAINTIKOM 2017)",
    "K3LRdlH-MEoC": "duplicate of JURTEKSI kualitas udara (2018)",
    "CHSYGLWDkRkC": "different author (HW Prayudha, UII)",
    "pyW8ca7W8N0C": "duplicate of kadar elektrolit (J-SISKO TECH 2019)",
}

# Abort if a run returns fewer than this share of the rows we already have.
MIN_KEEP_RATIO = 0.8

USER_AGENT = "Mozilla/5.0 (compatible; imzack-portfolio-updater/1.0)"


# ---------------------------------------------------------------------------
# Fetch + parse
# ---------------------------------------------------------------------------


def fetch(url: str) -> str:
    request = urllib.request.Request(
        url, headers={"User-Agent": USER_AGENT, "Accept-Language": "id,en;q=0.8"}
    )
    with urllib.request.urlopen(request, timeout=30) as response:
        return response.read().decode("utf-8", errors="replace")


class ScholarPage(HTMLParser):
    """Collects publication rows and the citation stats table."""

    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.rows: list[dict] = []
        self.stats: list[str] = []
        self._row: dict | None = None
        self._field: str | None = None
        self._gray = 0  # which gs_gray div inside the row (0=authors, 1=venue)
        self._stat = False

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        cls = a.get("class", "") or ""

        if tag == "tr" and "gsc_a_tr" in cls:
            self._row = {"t": "", "a": "", "v": "", "y": "", "c": "", "u": ""}
            self._gray = 0
        elif self._row is not None:
            if tag == "a" and "gsc_a_at" in cls:
                self._row["u"] = BASE + html.unescape(a.get("href") or a.get("data-href") or "")
                self._field = "t"
            elif tag == "div" and "gs_gray" in cls:
                self._field = "a" if self._gray == 0 else "v"
                self._gray += 1
            elif tag == "a" and "gsc_a_ac" in cls:
                self._field = "c"
            elif tag == "span" and "gsc_a_h" in cls:
                self._field = "y"

        if tag == "td" and "gsc_rsb_std" in cls:
            self._stat = True
            self.stats.append("")

    def handle_endtag(self, tag):
        if tag in ("a", "div", "span"):
            self._field = None
        if tag == "td":
            self._stat = False
        if tag == "tr" and self._row is not None:
            if self._row["t"].strip():
                self.rows.append(self._row)
            self._row = None

    def handle_data(self, data):
        if self._row is not None and self._field:
            self._row[self._field] += data
        if self._stat:
            self.stats[-1] += data


def scrape() -> tuple[list[dict], list[int]]:
    rows: list[dict] = []
    stats: list[int] = []
    start = 0
    while True:
        url = f"{PROFILE_URL}&cstart={start}&pagesize=100&sortby=pubdate"
        page = ScholarPage()
        page.feed(fetch(url))
        if start == 0:
            stats = [int(re.sub(r"\D", "", s) or 0) for s in page.stats]
        rows.extend(page.rows)
        if len(page.rows) < 100:
            break
        start += 100
        time.sleep(3)  # be polite between pages
    return rows, stats


# ---------------------------------------------------------------------------
# Clean
# ---------------------------------------------------------------------------


def tidy(text: str) -> str:
    text = text.replace("â€“", "–").replace("�", "")
    return re.sub(r"\s+", " ", text).strip()


def clean(rows: list[dict]) -> list[dict]:
    out = []
    for row in rows:
        citation_id = re.search(r"citation_for_view=[^:]+:([^&]+)", row["u"])
        if citation_id and citation_id.group(1) in EXCLUDE:
            continue

        year = int(row["y"]) if row["y"].strip().isdigit() else None
        if year is not None and year < 2000:  # Scholar sometimes shows bogus years
            year = None

        venue = tidy(row["v"])
        if year:
            venue = re.sub(rf",?\s*{year}$", "", venue).strip()

        link = re.sub(r"&(pagesize|sortby|cstart)=[^&]*", "", row["u"])
        cites = re.sub(r"\D", "", row["c"])

        out.append(
            {
                "t": tidy(row["t"]),
                "a": tidy(row["a"]),
                "v": venue,
                "y": year,
                "c": int(cites) if cites else 0,
                "u": link,
            }
        )
    return out


# ---------------------------------------------------------------------------
# Write
# ---------------------------------------------------------------------------


def existing() -> tuple[list[dict], dict]:
    if not OUTPUT.exists():
        return [], {}
    text = OUTPUT.read_text(encoding="utf-8")
    pubs = re.search(r"const PUBLICATIONS = (\[.*?\n\]);", text, re.S)
    prof = re.search(r"const SCHOLAR_PROFILE = (\{.*?\});", text, re.S)
    publications = json.loads(pubs.group(1)) if pubs else []
    profile = {}
    if prof:
        for key, value in re.findall(r"(\w+): ([^,\n]+),", prof.group(1)):
            profile[key] = value.strip().strip('"')
    return publications, profile


def render(publications: list[dict], stats: list[int]) -> str:
    citations, h_index, i10_index = stats[0], stats[2], stats[4]
    month = date.today().strftime("%B %Y")
    rows = ",\n".join("  " + json.dumps(p, ensure_ascii=False) for p in publications)
    return f"""/* =========================================================
   ZACK PORTFOLIO
   Publications — Google Scholar
   ---------------------------------------------------------
   GENERATED by scripts/update_publications.py (runs weekly via
   .github/workflows/update-publications.yml). Edit the script's
   EXCLUDE list to hide entries; manual edits here are overwritten.
   Source: {PROFILE_URL}
   ========================================================= */

const SCHOLAR_PROFILE = {{
  url: "{PROFILE_URL}",
  citations: {citations},
  hIndex: {h_index},
  i10Index: {i10_index},
  updated: "{month}",
}};

const PUBLICATIONS = [
{rows}
];
"""


# ---------------------------------------------------------------------------
# SINTA
# ---------------------------------------------------------------------------


def parse_sinta(page: str) -> dict | None:
    """Read the author card for SINTA_ID from the SINTA search results page."""
    text = re.sub(r"<script.*?</script>|<style.*?</style>", "", page, flags=re.S)
    lines = [
        line.strip()
        for line in html.unescape(re.sub(r"<[^>]+>", "\n", text)).split("\n")
        if line.strip()
    ]
    try:
        id_at = lines.index(f"SINTA ID : {SINTA_ID}")
    except ValueError:
        return None

    def number_before(label: str) -> int | None:
        for k in range(id_at, min(id_at + 12, len(lines))):
            if lines[k] == label and k > 0:
                value = re.sub(r"\D", "", lines[k - 1])
                return int(value) if value else None
        return None

    def metric(label: str) -> int | None:
        for k in range(id_at, min(id_at + 60, len(lines) - 2)):
            if lines[k] == label and lines[k + 1] == ":":
                value = re.sub(r"\D", "", lines[k + 2])
                return int(value) if value else None
        return None

    subjects = []
    if "Subjects :" in lines[id_at:]:
        k = lines.index("Subjects :", id_at) + 1
        while k < len(lines) and lines[k] != "Metrics":
            subjects.append(lines[k])
            k += 1

    return {
        "name": lines[id_at - 3].title(),
        "affiliation": lines[id_at - 2],
        "program": lines[id_at - 1],
        "scoreOverall": number_before("SINTA Score Overall"),
        "score3Yr": number_before("SINTA Score 3Yr"),
        "scopusHIndex": metric("Scopus H-index"),
        "wosHIndex": metric("Wos H-index"),
        "scholarHIndex": metric("Google Scholar H-index"),
        "subjects": subjects,
    }


def render_sinta(profile: dict) -> str:
    month = date.today().strftime("%B %Y")
    j = lambda value: json.dumps(value, ensure_ascii=False)
    subjects = "".join(f"\n    {j(s)}," for s in profile["subjects"])
    return f"""/* =========================================================
   ZACK PORTFOLIO
   SINTA Profile (Kemdiktisaintek)
   ---------------------------------------------------------
   GENERATED by scripts/update_publications.py when SINTA is
   reachable; otherwise the last snapshot is kept.
   Source: {SINTA_SEARCH_URL}
   Only fields with real data are shown on the page.
   ========================================================= */

const SINTA_PROFILE = {{
  id: "{SINTA_ID}",
  url: "https://sinta.kemdiktisaintek.go.id/authors/profile/{SINTA_ID}",
  name: {j(profile["name"])},
  affiliation: {j(profile["affiliation"])},
  program: {j(profile["program"])},
  scoreOverall: {j(profile["scoreOverall"])},
  score3Yr: {j(profile["score3Yr"])},
  scopusHIndex: {j(profile["scopusHIndex"])},
  wosHIndex: {j(profile["wosHIndex"])},
  scholarHIndex: {j(profile["scholarHIndex"])},
  subjects: [{subjects}
  ],
  updated: "{month}",
}};
"""


def update_sinta(page: str | None = None) -> None:
    try:
        page = page if page is not None else fetch(SINTA_SEARCH_URL)
    except Exception as error:
        print(f"SINTA fetch failed, keeping current data: {error}")
        return

    profile = parse_sinta(page)
    if not profile or profile["scoreOverall"] is None:
        print("SINTA card not found (blocked or layout changed). Keeping current data.")
        return

    old = SINTA_OUTPUT.read_text(encoding="utf-8") if SINTA_OUTPUT.exists() else ""
    new = render_sinta(profile)
    strip_date = lambda text: re.sub(r'updated: "[^"]*"', "", text)
    if strip_date(old) == strip_date(new):
        print("SINTA: no changes.")
        return

    SINTA_OUTPUT.write_text(new, encoding="utf-8")
    print(f"SINTA updated: score {profile['scoreOverall']} (3Yr {profile['score3Yr']}).")


def main() -> int:
    update_sinta()

    try:
        raw, stats = scrape()
    except Exception as error:  # network error, blocked, etc.
        print(f"Fetch failed, keeping current data: {error}")
        return 0

    publications = clean(raw)
    previous, _ = existing()

    if len(stats) < 6 or not publications:
        print("Scholar page looked empty or blocked (CAPTCHA?). Keeping current data.")
        return 0

    if previous and len(publications) < len(previous) * MIN_KEEP_RATIO:
        print(
            f"Only {len(publications)} rows vs {len(previous)} before — "
            "looks like a partial fetch. Keeping current data."
        )
        return 0

    old_text = OUTPUT.read_text(encoding="utf-8") if OUTPUT.exists() else ""
    old_stats = re.findall(r"(citations|hIndex|i10Index): (\d+)", old_text)
    new_stats = [("citations", str(stats[0])), ("hIndex", str(stats[2])), ("i10Index", str(stats[4]))]

    if publications == previous and old_stats == new_stats:
        print(f"No changes ({len(publications)} publications).")
        return 0

    OUTPUT.write_text(render(publications, stats), encoding="utf-8")
    print(
        f"Updated: {len(previous)} -> {len(publications)} publications, "
        f"citations {dict(old_stats).get('citations', '?')} -> {stats[0]}."
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
