# 02 — Report & Matrix Templates (Reusable)

> Copy these templates into `output_test/<audit_name>/`. English only,
> every report < 350 lines.

## Template A — Master Audit Summary (`00_MASTER_AUDIT_SUMMARY.md`)

```markdown
# 00 — Master Audit Summary (<AUDIT_SUBJECT>)

> Audit date: <YYYY-MM-DD> · Project: FULL_CINEMA_MANANAGTSYSTEM
> Target: <container> URL <base_url>
> Session: <auth_method> <user> (validated via cred_test.py)

## 1. Environment discovered
| Service | URL/Port | State |
|---|---|---|
| ... | ... | ... |

## 2. Deliverables index
| Artefact | Content |
|---|---|
| `00_MASTER_AUDIT_SUMMARY.md` | this file |
| `01_...` | bug matrix, structure, scaling |
| `02_...` | menu consolidation blueprint |
| `03_...` | device/API audit |
| `04_...` | performance & load times |
| `05_...` | UI/UX redesign blueprint |
| `06_...` | feature roadmap |
| `reports/` | RBAC mirror, API probes |
| `screenshots/` | N PNGs × R routes |
| `logs/` | timings.csv, perf_metrics.json, console_errors.log |

## 3. Top findings (ranked)
| # | Severity | Finding | Report |
|---|---|---|---|
| 1 | HIGH | ... | 01 |

## 4. Verdicts vs baseline
| Domain | Routes checked | Status |
|---|---|---|
| ... | ... | 200 ✓ |
```

## Template B — Issue Findings Matrix (per report)

```markdown
## Findings Table
| Issue ID | Audit File/Artifact | Category | Severity | Target Source File(s) & Lines | Exact Defect | Planned Fix |
|---|---|---|---|---|---|---|
| F1 | report 02 | UI/UX | HIGH | app/includes/x.php:78-128 | ... | ... |

## Detailed Analysis
### F1 — <title>
- **Category:** Bug / UI / UX / A11y / Perf
- **Source:** `app/path/file.php:LXX-LYY`
- **Evidence:** screenshot / log excerpt / DOM snippet
- **Impact:** what breaks or degrades
- **Planned Fix:** concrete change
```

## Template C — Performance Report (`04_PERFORMANCE_AND_LOAD_TIMES.md`)

```markdown
# 04 — Performance & Load Times

## 1. Methodology
- Cold load: first nav after login (1920×1080).
- N routes sequentially: Page.navigate → readyState complete → Performance API.
- wall_ms includes fixed settle delay; use ttfb/dcl/fcp/lcp for real times.
- Slow-resource rule: responseEnd − startTime > 300 ms.

## 2. Cold load
| Metric | Value |
|---|---|
| TTFB | X ms |
| DCL | X ms |
| FCP | X ms |
| LCP | X ms |

## 3. Per-route matrix
| Metric | min | avg | max |
|---|---|---|---|
| TTFB | X ms | X ms | X ms (route) |

## 4. Error sources
| Count | Source | Impact |
|---|---|---|

## 5. Bottlenecks & proposals
| # | Finding | Fix | Expected gain |
|---|---|---|---|

## 6. Verdicts vs targets
| Target | Measured | Verdict |
|---|---|---|
```

## Template D — RBAC Mirror Matrix (L1–L4)

```markdown
## L1 LDAP group → DB role → members
## L2 DB role → permissions
## L3 permission → routes → in menu?
| permission | routes | in_menu |
## L4 category → menu item → gate → visibility
| category | item | requires | staffFree | mgmt | staff | customer |
```

## Prompt Templates for Future Audits

```
PLAN PROMPT:
"Conduct a forensic audit of <TARGET_SURFACE> at <URL>. Inspect every route
listed below. For each: 5-viewpoint screenshots, TTFB/DCL/FCP/LCP timings,
<details> count, console/network error polling. Parse app/includes/auth.php and
app/includes/*_nav.php for RBAC gate validation. Output: 00_MASTER_AUDIT_SUMMARY.md
through 06_FEATURE_ROADMAP.md per docs/AUDIT/ templates."

ACT PROMPT:
"Implement fixes for Issue IDs <F1..Fn> per the approved findings matrix. Modify
only the listed source files. Run Pass 1 (syntax + code audit + wc -l < 350),
then Pass 2 (runtime verification against every Issue ID). After both pass,
clean output_test/<audit_name>/."
```
