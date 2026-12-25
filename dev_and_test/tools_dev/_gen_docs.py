import os
import pathlib

# Rev. 87: dynamic repo root resolution (no machine-specific absolute paths).
BASE = str(pathlib.Path(__file__).resolve().parents[2])
p = BASE + '/docs/00_future_project/00_MASTER_SYSTEM_ARCHITECTURE.md'
# Read current, truncate to first 210 lines (removes duplicates)
with open(p) as fh:
    lines = fh.readlines()
# Find the end of the first good section (ends with "## 5. Explicit non-goals...")
end_idx = None
for i, line in enumerate(lines):
    if '## 5. Explicit non-goals' in line:
        # Find end of that section
        for j in range(i, len(lines)):
            if lines[j].strip() == '' and j+1 < len(lines) and lines[j+1].strip() == '':
                end_idx = j + 1
                break
            if j+1 >= len(lines) or lines[j+1].startswith('#'):
                end_idx = j + 1
                break
        break
if end_idx:
    with open(p, 'w') as f:
        f.writelines(lines[:end_idx])
    print(f'TRUNCATED to {end_idx} lines, {os.path.getsize(p)} bytes')
else:
    print('ERROR: no end found')
