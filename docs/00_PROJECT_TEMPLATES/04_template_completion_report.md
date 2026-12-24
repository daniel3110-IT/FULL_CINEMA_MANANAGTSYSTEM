---
title: Implementation & Completion Report Template
type: template
version: 1.0
updated: 2026-12-17
---

# 04_template_completion_report.md — Implementation & Completion Report Template

> **How to use:** after finishing an implementation in **ACT MODE**, copy this to
> `docs/01_project_requirements/requirement_<name>/completion_report.md`.
> Replace every `«placeholder»`. Output a short summary in the chat **and** save this file.

---

# Completion Report — «requirement title»

> Status: **COMPLETED** · «DD.MM.YYYY» · Requirement: `requirement_<name>.md`
> Execution hub: `docs/01_project_requirements/requirement_<name>/`

## 1. Summary

«2–4 lines: what was delivered and the observable result.»

## 2. Changed files

| File | Change type | Note |
|---|---|---|
| `kino/…` | added / modified / deleted | «…» |
| `docs/…` | added / modified | «…» |

## 3. Verification

| Gate | Command | Result |
|---|---|---|
| PHP lint | `php -l <file>` | «pass» |
| Repo audit | `python3 tools/code_audit.py` | «exit 0» |
| Tests | «smoke / e2e / unittest» | «green · baseline unchanged» |
| Manual / rendered check | «…» | «no regression» |

## 4. `/docs` synchronization

| Doc | Updated? | Note |
|---|---|---|
| `docs/README.md` | «yes / no» | «…» |
| `docs/04_status_and_history/current_state.md` | «yes / no» | «chapter 3x» |
| «Other affected doc» | «yes / no» | «…» |

## 5. README & requirement updates

- [ ] `docs/01_project_requirements/README.md` updated
- [ ] `docs/00_future_project/README.md` updated (requirement removed from backlog)
- [ ] Parent project `README.md` updated (if any)
- [ ] `requirement_<name>.md` updated (status → IMPLEMENTED, links to this report)

## 6. Open items / follow-ups

- «None — or list remaining tasks with an owner.»

## 7. Security compliance

- [ ] **No Git actions executed by the AI** — all Git/GitHub operations are manual.
- [ ] No secret outside `.env`; `test_credentials.md` stays fictional.
