#!/usr/bin/env python3
"""Static consistency check for the renamed cinehausdb.sql (Rev. 90 rename wave).

Reads app/sql/cinehausdb.sql and reports:
  A) CREATE TABLE names
  B) references to tables (INSERT INTO / ALTER TABLE / REFERENCES / UPDATE /
     DELETE FROM / FROM ...) that never appear in the CREATE TABLE set
  C) 'ALTER TABLE `t` ADD COLUMN `c`' guarded strings where `t` is unknown or
     the column already exists in the CREATE TABLE block
  D) CREATE INDEX / ADD INDEX on unknown tables
"""
import re
import sys
from pathlib import Path

SQL = Path(sys.argv[1] if len(sys.argv) > 1 else "app/sql/cinehausdb.sql")
text = SQL.read_text(encoding="utf-8", errors="replace")

# A) CREATE TABLE blocks -----------------------------------------------------
create_re = re.compile(r"CREATE TABLE IF NOT EXISTS `([^`]+)`\s*\(", re.S)
tables = {}
for m in create_re.finditer(text):
    name = m.group(1)
    # capture the block up to the closing ") ENGINE="
    start = m.end()
    end = text.find(") ENGINE=", start)
    block = text[start:end]
    cols = set(re.findall(r"^\s*`([^`]+)`\s+\w", block, re.M))
    tables[name] = cols
print(f"CREATE TABLE blocks: {len(tables)}")

alias_map = {}  # raw identifiers found in create-table name -> normalized

# B) table references ---------------------------------------------------------
ref_patterns = [
    r"INSERT\s+(?:IGNORE\s+)?INTO\s+`([^`]+)`",
    r"ALTER TABLE\s+`([^`]+)`",
    r"REFERENCES\s+`([^`]+)`",
    r"UPDATE\s+`([^`]+)`",
    r"DELETE\s+FROM\s+`([^`]+)`",
    r"REPLACE\s+INTO\s+`([^`]+)`",
]
unknown = {}
for pat in ref_patterns:
    for m in re.finditer(pat, text, re.I):
        name = m.group(1)
        if name not in tables:
            unknown.setdefault(name, []).append(m.start())

print("\n-- Unknown table references (outside CREATE TABLE set) --")
for name, pos in sorted(unknown.items()):
    line = text.count("\n", 0, pos[0]) + 1
    print(f"  {name!r}  (first at line {line}, {len(pos)}x)")

# C) guarded ALTER TABLE ... ADD COLUMN strings -------------------------------
alter_re = re.compile(
    r"'(ALTER TABLE `([^`]+)`[^']*)'", re.S)
bad_alter = []
for m in alter_re.finditer(text):
    stmt = m.group(1)
    t = m.group(2)
    colm = re.search(r"ADD COLUMN\s+`([^`]+)`", stmt)
    if t not in tables:
        line = text.count("\n", 0, m.start()) + 1
        bad_alter.append((line, t, None, "table unknown"))
        continue
    if colm and colm.group(1) in tables[t]:
        # informational: guarded ALTER adds a column that already exists in
        # the CREATE TABLE (harmless because the guard SELECT skips it when
        # information_schema shows the column) -> only report unknown cols
        pass
print("\n-- Guarded ALTERs with unknown tables --")
if bad_alter:
    for line, t, _, why in bad_alter:
        print(f"  line {line}: table {t!r}: {why}")
else:
    print("  none")

# D) CREATE INDEX / ADD INDEX -------------------------------------------------
idx_re = re.compile(r"CREATE\s+(?:UNIQUE\s+)?INDEX\s+`([^`]+)`\s+ON\s+`([^`]+)`", re.I)
bad_idx = []
for m in idx_re.finditer(text):
    if m.group(2) not in tables:
        line = text.count("\n", 0, m.start()) + 1
        bad_idx.append((line, m.group(1), m.group(2)))
print("\n-- CREATE INDEX on unknown tables --")
if bad_idx:
    for line, i, t in bad_idx:
        print(f"  line {line}: index {i!r} -> table {t!r} unknown")
else:
    print("  none")

# E) shared @sql guard scans: information_schema lookups referencing foreign
#    schema/table literals ------------------------------------------------
guard_re = re.compile(
    r"TABLE_SCHEMA\s*=\s*'([^']+)'\s+AND\s+TABLE_NAME\s*=\s*'([^']+)'")
seen_guard = {}
for m in guard_re.finditer(text):
    scheme, tname = m.group(1), m.group(2)
    seen_guard.setdefault((scheme, tname), 0)
    seen_guard[(scheme, tname)] += 1
print("\n-- information_schema guard literals (schema, table) --")
for (scheme, tname), n in sorted(seen_guard.items()):
    flag = "" if tname in tables else "  <-- TABLE NOT IN CREATE SET"
    print(f"  {scheme}.{tname}  x{n}{flag}")

# E) INSERT column list check -------------------------------------------------
# Parse `INSERT INTO `t` (`c1`,`c2`,...)` and verify every column exists in
# the CREATE TABLE definition for `t` (when the column set could be parsed).
print("\n-- INSERT column lists vs CREATE TABLE columns --")
ins_re = re.compile(
    r"INSERT\s+(?:IGNORE\s+)?INTO\s+`([^`]+)`\s*\(([^)]*)\)", re.I)
missing_cols = {}
checked = 0
for m in ins_re.finditer(text):
    t, collist = m.group(1), m.group(2)
    if t not in tables:
        continue
    cols = [c.strip().strip("`") for c in collist.split(",") if c.strip()]
    if not cols or any(" " in c for c in cols):
        continue  # not a plain column list (e.g. VALUES list)
    checked += 1
    if tables[t]:
        for c in cols:
            if c not in tables[t]:
                line = text.count("\n", 0, m.start()) + 1
                missing_cols.setdefault((t, c), []).append(line)
print(f"  checked {checked} INSERT column lists")
if missing_cols:
    for (t, c), lines in sorted(missing_cols.items()):
        print(f"  INSERT INTO `{t}`: column `{c}` NOT in CREATE TABLE  (line {lines[0]})")
else:
    print("  all INSERT columns exist in the CREATE TABLE definitions")

# F) total CREATE TABLE count ------------------------------------------------
all_ct = len(re.findall(r"CREATE\s+TABLE", text, re.I))
print(f"\nCREATE TABLE occurrences (incl. non-IF variants): {all_ct}")

# G) duplicate columns inside a CREATE TABLE ---------------------------------
print("\n-- duplicate columns in CREATE TABLE --")
dupes = False
for name, cols in tables.items():
    block = None
    m = re.search(r"CREATE TABLE IF NOT EXISTS `" + re.escape(name) + r"`\s*\(", text)
    if not m:
        continue
    end = text.find(") ENGINE=", m.end())
    block = text[m.end():end]
    all_cols = re.findall(r"^\s*`([^`]+)`\s+\w", block, re.M)
    seen = {}
    for c in all_cols:
        seen[c] = seen.get(c, 0) + 1
    for c, n in seen.items():
        if n > 1:
            dupes = True
            print(f"  `{name}`: column `{c}` declared {n} times")
if not dupes:
    print("  none")

# H) FOREIGN KEY column/table check ------------------------------------------
print("\n-- FOREIGN KEY targets (table + column) --")
# gather columns also added via ALTER TABLE 'ADD COLUMN' guard strings
addcol_re = re.compile(
    r"ALTER TABLE `([^`]+)`\s+ADD (?:COLUMN )?(?:IF NOT EXISTS )?`([^`]+)`")
for m in addcol_re.finditer(text):
    t, c = m.group(1), m.group(2)
    if t in tables:
        tables[t].add(c)
fk_re = re.compile(
    r"FOREIGN KEY\s*\(`([^`]+)`\)\s*REFERENCES\s*`([^`]+)`\s*\(`([^`]+)`\)", re.I)
fk_bad = set()
for m in fk_re.finditer(text):
    col, t, rcol = m.group(1), m.group(2), m.group(3)
    if t not in tables:
        fk_bad.add(("table missing", t, rcol))
    elif rcol not in tables[t]:
        fk_bad.add(("column missing", t, rcol))
if fk_bad:
    for why, t, c in sorted(fk_bad):
        print(f"  FK -> `{t}` (`{c}`): {why}")
else:
    print("  none")

# I) INSERT ... VALUES tuple arity check --------------------------------------
print("\n-- INSERT VALUES arity --")
def split_top(s, sep=","):
    parts, cur, depth, q = [], [], 0, None
    i = 0
    while i < len(s):
        ch = s[i]
        if q:
            cur.append(ch)
            if ch == "\\" and i + 1 < len(s):
                cur.append(s[i + 1]); i += 2; continue
            if ch == q:
                q = None
        elif ch in "'\"":
            q = ch; cur.append(ch)
        elif ch == "(":
            depth += 1; cur.append(ch)
        elif ch == ")":
            depth -= 1; cur.append(ch)
        elif ch == sep and depth == 0:
            parts.append("".join(cur)); cur = []
        else:
            cur.append(ch)
        i += 1
    parts.append("".join(cur))
    return parts

bad_arity = []
values_checked = 0
ins_vals_re = re.compile(
    r"INSERT\s+(?:IGNORE\s+)?INTO\s+`([^`]+)`\s*\(([^)]*)\)\s*VALUES\s*", re.I)
for m in ins_vals_re.finditer(text):
    t = m.group(1)
    ncols = len([c for c in m.group(2).split(",") if c.strip()])
    # scan tuples until the statement terminator ';' at depth 0 outside quotes
    i = m.end()
    tuples, cur, depth, q = [], [], 0, None
    while i < len(text):
        ch = text[i]
        if q:
            if ch == "\\" and i + 1 < len(text):
                cur.append(ch); cur.append(text[i+1]); i += 2; continue
            cur.append(ch)
            if ch == q: q = None
        elif ch in "'\"":
            q = ch; cur.append(ch)
        elif ch == "(":
            depth += 1
            if depth > 1: cur.append(ch)
        elif ch == ")":
            depth -= 1
            if depth == 0:
                tuples.append("".join(cur)); cur = []
            else:
                cur.append(ch)
        elif depth == 0 and text.startswith("ON DUPLICATE", i):
            break
        elif ch == ";" and depth == 0:
            break
        elif depth >= 1:
            cur.append(ch)
        i += 1
    values_checked += 1
    for tup in tuples:
        nvals = len(split_top(tup))
        if nvals != ncols:
            line = text.count("\n", 0, m.start()) + 1
            bad_arity.append((line, t, ncols, nvals))
print(f"  checked {values_checked} INSERT..VALUES statements")
if bad_arity:
    for line, t, ncols, nvals in bad_arity[:40]:
        print(f"  line {line}: INSERT INTO `{t}` expects {ncols} cols, tuple has {nvals}")
else:
    print("  all tuples match column counts")

# J) FK creation order (referenced table must be created earlier) ------------
print("\n-- FK creation order --")
create_pos = []
for m in create_re.finditer(text):
    create_pos.append((m.start(), m.group(1)))
order_issues = []
for m in create_re.finditer(text):
    tname = m.group(1)
    end = text.find(") ENGINE=", m.end())
    block_start = m.start()
    block = text[m.end():end]
    for fk in re.finditer(r"REFERENCES\s+`([^`]+)`", block):
        ref = fk.group(1)
        ref_pos = next((p for p, n in create_pos if n == ref), None)
        if ref_pos is None:
            continue  # unknown table handled by check H
        if ref_pos > block_start:
            order_issues.append((tname, ref))
if order_issues:
    for t, ref in sorted(set(order_issues)):
        print(f"  `{t}` references `{ref}` which is created LATER in the file")
else:
    print("  none")

# K) information_schema guard COLUMN_NAME literals vs real columns -----------
print("\n-- guard COLUMN_NAME literals not matching CREATE TABLE columns --")
# (also add columns via 'ADD COLUMN' strings gathered in check H)
guard_col_bad = {}
pair_re = re.compile(
    r"TABLE_NAME\s*=\s*'([^']+)'[^;]{0,200}?COLUMN_NAME\s*=\s*'([^']+)'", re.S)
pair_re_rev = re.compile(
    r"COLUMN_NAME\s*=\s*'([^']+)'[^;]{0,200}?TABLE_NAME\s*=\s*'([^']+)'", re.S)
pairs = set()
for m in pair_re.finditer(text):
    pairs.add((m.group(1), m.group(2)))
for m in pair_re_rev.finditer(text):
    pairs.add((m.group(2), m.group(1)))
for t, c in sorted(pairs):
    if t in tables and c not in tables[t]:
        guard_col_bad.setdefault((t, c), 0)
        guard_col_bad[(t, c)] += 1
if guard_col_bad:
    for (t, c), n in sorted(guard_col_bad.items()):
        print(f"  guard checks column `{t}`.`{c}` — NOT in CREATE/ALTER column set  x{n}")
else:
    print("  none")

print("\nDone.")




