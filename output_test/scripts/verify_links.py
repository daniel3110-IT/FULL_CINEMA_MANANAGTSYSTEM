#!/usr/bin/env python3
"""Final verification: every markdown image link resolves to an existing PNG."""
import re
import sys
from pathlib import Path

root = Path(__file__).resolve().parent.parent
tot = miss = 0
for md in root.rglob("*.md"):
    txt = md.read_text(encoding="utf-8", errors="ignore")
    for m in re.finditer(r"\]\(([^)]+\.png)\)", txt):
        tot += 1
        if not (md.parent / m.group(1)).resolve().exists():
            miss += 1
            print("MISSING", md.relative_to(root), m.group(1))
print("markdown-link png refs:", tot, "missing:", miss)
sys.exit(0 if miss == 0 else 1)
