# Traceability: Findings to Measures

Every finding of the audit of 2027-01-01 has at least one measure. IDs such as `CI-`, `TD-`, `UX-`
and `N-` are explained in the folders of this roadmap.

## 1. Audit findings F-01 to F-22

| Finding | Defect | Measures |
|---|---|---|
| F-01 | D-04, D-05 | MEM-004, IAM-002, IAM-003, TD-07 |
| F-02 | D-06 | IAM-002, IAM-040, TD-07 |
| F-03 | D-03 | Redesign section 5, CI-20 |
| F-04, F-05, F-06 | D-11 | Retest, POS-055, OPS-036 |
| F-07 | D-07 | INT-038 |
| F-08 | D-09 | MKT-008, TD-01, TD-02 |
| F-09 | D-10 | CI-17, WEB-022, WEB-023, OPS-014 |
| F-10 | D-08 | CI-18, UX-05, FAC-033 |
| F-11 | none | UX-04, redesign step 2 |
| F-12 | D-14 | WEB-034, OPS-006 |
| F-13 | none | WEB-009 to WEB-012, UX-03 |
| F-14 | D-12 | IAM-023, IAM-024, IAM-040, IAM-060 |
| F-15 | none | Correct the documentation |
| F-16 | D-15 | Section 3 |
| F-17 | none | WEB-033 |
| F-18 | D-13 | MEM-020 |
| F-19 | D-01 | Retest, IAM-045, OPS-035 |
| F-20 | D-02 | Retest, IAM-010, IAM-011 |
| F-21 | D-10 | STF-001, STF-003, CI-17 |
| F-22 | D-17 | CI-15, INT-003, INT-004 |
| Account names in the documentation | D-16 | TD-07 |

## 2. Findings from the code review N-01 to N-31

| Finding | Measures |
|---|---|
| N-01 | TIX-001 to TIX-005 |
| N-02 | TIX-006, CI-03, MEM-037 |
| N-03 | POS-001, CI-03 |
| N-04 | FIN-001 to FIN-005, POS-005, SHP-031 |
| N-05 | POS-002 |
| N-06 | TIX-011 to TIX-013, POS-032 |
| N-07 | CI-07, CI-09, OPS-021 |
| N-08 | FIN-009 |
| N-09 | WEB-003, WEB-010, OPS-037 |
| N-10 | POS-055 |
| N-11, N-12 | `03-docs-migration.md` |
| N-13 | CI-09, OPS-024 |
| N-14 | TIX-039, TIX-042, POS-003, POS-004, INT-016 |
| N-15 | TD-03, OPS-039 |
| N-16 | AS-06 |
| N-17 | WEB-003, TIX-031 |
| N-18 | TIX-033, TIX-034, TIX-037 |
| N-19 | CI-24 |
| N-20 | CI-08, OPS-025, CTL-022 |
| N-21 | CTL-004, TIX-050 |
| N-22 | CI-22, AIX-025 |
| N-23 | CI-19, PRG-017, PRG-018 |
| N-24 | CI-06, MEM-040 |
| N-25 | CI-14, CTL-008, CTL-016, CTL-019 |
| N-26 | CI-23, SIG-004 |
| N-27 | FIN-016, FIN-017 |
| N-28 | STF-034 |
| N-29 | FAC-003, FAC-004 |
| N-30 | MKT-022, TIX-018 |
| N-31 | CTL-025, TIX-056 |

## 3. Open slices of the Phase II plan

| Old ID | Topic | New ID |
|---|---|---|
| F-139, F-159 | Modules and feature switches | OPS-049 |
| F-140 | Route registry | IAM-021 |
| F-141, F-142 | Shared parts, colour check | Redesign step 1, CI-27 |
| F-143 | Error handling | OPS-006, OPS-007 |
| F-144, F-145 | API description and versions | INT-042, INT-043 |
| F-146 | Migrations | CI-11, OPS-023 |
| F-147 | English names | CI-29 |
| F-148 | Translation check | OPS-037 |
| F-149 | Accessibility | ACC-001 to ACC-060 |
| F-150, F-151 | Speed and page cache | OPS-013, OPS-014, WEB-058 |
| F-152 | Sessions | IAM-012 |
| F-154 | Static analysis | OPS-027 |
| F-155 | Same containers | OPS-050 |
| F-156 | Backup and restore | OPS-015 to OPS-018 |
| F-157 | Structured log | OPS-009 |
| F-160 | Request limits | INT-046 |
| F-161 | Privacy tools | IAM-057, IAM-058, MEM-011, MEM-012 |

F-138 and F-162 to F-165 stay excluded, as decided in the Phase II plan.

## 4. Open marketing plan in `PLAN.md` and `TASKS.md`

All tasks there are still unchecked. The tables exist in the schema. `F-103` to `F-114` in these files
are marketing topics, while the code uses the same numbers for integration topics.

| Old ID in `PLAN.md` | Topic | New ID |
|---|---|---|
| F-077, F-099 | Ad areas and schedule | MKT-010, MKT-011 |
| F-078, F-082 | Example ads, mascot files | AS-06, MKT-055 |
| F-103 | Promo code batches | MKT-026 |
| F-104 | Newsletter list | MKT-029 to MKT-031 |
| F-105 | Views and clicks | MKT-014 |
| F-106 | Social accounts | MKT-041 |
| F-107 | QR codes and links | MKT-046 |
| F-108 | Comparison test | MKT-048 |
| F-109 | Automatic messages | MKT-049, MKT-050 |
| F-110 | Press area | MKT-052 |
| F-111 | Sponsors | MKT-017, MKT-018 |
| F-112 | Text help | AIX-041 |
| F-113 | Notices | WEB-045 |
| F-114 | Campaign result | MKT-059 |
