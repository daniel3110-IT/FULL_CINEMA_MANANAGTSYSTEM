#!/usr/bin/env python3
"""Sentinel-guard check: for each 'one sentinel per table' guarded ALTER,
verify that when the sentinel is missing on a fresh DB, none of the ADD
COLUMNs already exist in the CREATE TABLE block (else -> ERROR 1060)."""
import re
from pathlib import Path

text = Path("app/sql/cinehausdb.sql").read_text(encoding="utf-8", errors="replace")

# raw CREATE TABLE columns
create = {}
for m in re.finditer(r"CREATE TABLE IF NOT EXISTS `([^`]+)`\s*\(", text):
    name = m.group(1)
    end = text.find(") ENGINE=", m.end())
    block = text[m.end():end]
    cols = re.findall(r"^\s*`([^`]+)`\s+\w", block, re.M)
    create[name] = set(cols)

# sentinel guards: TABLE_NAME='X' AND COLUMN_NAME='S' ... ALTER adds cols
pat = re.compile(
    r"TABLE_NAME='([a-z_]+)' AND COLUMN_NAME='([a-z_]+)'\)=0, "
    r"'(ALTER TABLE `[^`]+`[^']*)'")
issues = 0
for m in pat.finditer(text):
    t, sentinel, alter = m.group(1), m.group(2), m.group(3)
    adds = re.findall(r"ADD COLUMN `([^`]+)`", alter)
    if t not in create:
        print(f"[?] table {t} not in CREATE set")
        continue
    existing = [c for c in adds if c in create[t]]
    if existing and sentinel not in create[t]:
        issues += 1
        line = text.count("\n", 0, m.start()) + 1
        print(f"line {line}: `{t}` sentinel `{sentinel}` missing on fresh DB "
              f"but ALTER re-adds existing: {existing}")
    elif sentinel in create[t]:
        pass  # guard will skip on fresh DB -> safe
print(f"issues: {issues}")
