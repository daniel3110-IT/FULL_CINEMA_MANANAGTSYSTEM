# Rev. 85 — 03_LDAP_IAM_BLUEPRINT.md (Deliverable 4: LDAP Directory & Cross-Service IAM)

> Canonical ENGLISH CNs. Base DN dc=cinehaus,dc=local (unchanged). Rendered via bin/ldap-render.sh
> from ldap/templates/*.ldif.tpl -> generated/ -> osixia bootstrap. Secrets only .env (LDAP_BIND_PASS etc).

## 1. Two-tier DIT (ADD ou=departments + ou=roles; keep ou=people/ou=services)
dc=cinehaus,dc=local
├─ ou=people            inetOrgPerson: super_admin, qa01, qa02, emp001..emp250 (NO service accounts)
├─ ou=departments       groupOfUniqueNames: 6 area groups (parent). member = role DNs + people DNs
├─ ou=roles             groupOfUniqueNames: 60 operational roles. member = people DNs
├─ ou=services          organizationalRole+simpleSecurityObject: svc_webapp (rw), svc_nextcloud (ro)
└─ ou=groups            DEPRECATED alias (1 revision, D-85-02): legacy 8 roles -> new role DNs; then remove.

Hierarchy rule: every role cn=<role>,ou=roles belongs to exactly one parent cn=<dept>,ou=departments.
Department group lists its role DNs as uniqueMember (structural) AND inherits people via role membership.
Effective membership of a person = direct role groups ∪ all parent department groups of those roles.

## 2. Account inventory (fictional Dev/Test; document in dev_and_test/credentials/01_ldap_accounts.md)
### 1 Super Admin (full root across ALL services)
- DN: uid=super_admin,ou=people,dc=cinehaus,dc=local
- uid: super_admin · cn: Super Admin · mail: super_admin@cinehaus.local · employeeID: CH-EMP-000000
- password: Admin#2026! (fictional; .env LDAP value). Groups: cn=super_admin,ou=roles +
  cn=dept_executive_admin_backoffice,ou=departments + legacy cn=admins,ou=groups (alias).
- Webapp: Benutzer.Rolle='mgmt' (global short-circuit). Nextcloud admin, Dolibarr admin,
  Invoice Ninja admin, Mail postmaster, Team Chat admin, LDAP group mapping owner.
### 2 Primary QA employees (multi-role boundary testing; uniform password)
- qa01: uid=qa01,ou=people,... · cn=QA Primary One · mail=qa01@cinehaus.local · employeeID=CH-EMP-900001
  roles: cinema_management + accounting_finance + audit_revenue_assurance + it_support (4, cross-dept).
- qa02: uid=qa02,... · cn=QA Primary Two · mail=qa02@cinehaus.local · employeeID=CH-EMP-900002
  roles: duty_shift_supervisor + ticketing_boxoffice + restaurant_dining_service + projection_cinema_tech (4).
- password (both): Staff#2026x (uniform, fictional). Webapp Rolle='mitarbeiter' (NOT mgmt) for boundary tests.
### 250 Simulation employees emp001..emp250 (uniform password Staff#2026x)
- DN: uid=empNNN,ou=people,dc=cinehaus,dc=local (NNN zero-padded 001..250)
- cn/givenName/sn: deterministic realistic German names from fixed name pools (mt_srand(85)).
- mail: empNNN@cinehaus.local · employeeID: CH-EMP-1NNNNN · description: department + shift.
- 2..4 overlapping operational roles each, assigned deterministically across shifts (algorithm §3).
- Webapp: JIT-provisioned on first LDAP login (Benutzer band 80000-80249, PassHash='!ldap', AuthQuelle='ldap').

## 3. Deterministic 250-employee multi-role seed algorithm
Generator: dev_and_test/tes_seed/seed_ldap_staff.php (NEW, <550 ln) + dev_and_test/docker_containers/ldap/templates/20_staff.ldif.tpl.
1. mt_srand(85) fixed seed. Name pools: 40 givenNames x 40 surnames (DE-realistic, fictional).
2. For n=1..250: uid=emp{pad3(n)}; pick givenName/sn via PRNG; mail/employeeID deterministic.
3. Role count k = 2 + (n mod 3) -> {2,3,4}. Primary dept = departments[n mod 6].
4. Choose k roles: 1..2 from primary dept + remainder from compatible depts (shift overlap matrix),
   no duplicate role; ensure cross-dept spread for QA realism. Sort role CNs.
5. Emit LDIF person entry (inetOrgPerson: uid,cn,givenName,sn,mail,employeeID,userPassword={SSHA}Staff#2026x,
   description) + add uniqueMember DN to each chosen role group + parent department group.
6. Idempotent: ldap-reset.sh --yes rebuilds from generated LDIF; DB side INSERT IGNORE band 80000-80249.
7. Verification: ldapsearch count ou=people = 253 (super_admin+qa01+qa02+250); each emp has 2-4 role groups.
Password hashing: slappasswd -s 'Staff#2026x' (SSHA) at render time; plaintext only in fictional credentials doc.

## 4. Six Area/Department groups (bilingual display metadata + mailing lists)
| ID | cn (ou=departments) | LabelDe | LabelEn | Mail list(s) |
|---|---|---|---|---|
| 1 | dept_executive_admin_backoffice | Führung & Verwaltung | Executive & Back Office | management@, accounting@ |
| 2 | dept_marketing_events_b2b | Marketing, Events & B2B | Marketing, Events & B2B | marketing@ |
| 3 | dept_front_of_house_service | Einlass & Gästeservice | Front of House & Guest Service | service@ |
| 4 | dept_gastronomy_hospitality | Gastronomie & Hospitality | Gastronomy & Hospitality | gastro@ |
| 5 | dept_entertainment_leisure | Entertainment & Freizeit | Entertainment & Leisure | entertainment@ |
| 6 | dept_tech_facility_safety | Technik, Facility & Sicherheit | Tech, Facility & Safety | tech-facility@ |
Role counts: 14+11+8+9+3+15 = 60. Full bilingual role registry + permissions: 03b_ROLE_REGISTRY.md.

## 5. Cross-service entitlement & group propagation (single source of truth = LDAP)
Propagation engine: app/includes/iam_sync_lib.php extended + IntegrationOrchestrator (05). On login/callback
and on iam_sync CLI/cron, compute effective groups (roles ∪ departments) and push to each ACTIVE instance:
| Service | Mapping rule |
|---|---|
| Cinehaus Web & POS | LDAP groups -> PersonalRolle.Schluessel -> MitarbeiterRolle(Quelle='ldap'); union permissions (02 §3); mgmt iff super_admin/admins. |
| Nextcloud | department -> Group Folder (NC groupfolders app) + Deck board (shift/event) + shared Calendar + Talk room; role -> NC group; via nextcloud_client ocs()/dav. svc_nextcloud ro bind; provisioning via svc_webapp. |
| Dolibarr | department -> warehouse/inventory access + procurement group; role -> product/BOM master-data perms; B2B/school CRM thirdparties; via erp_client_request('dolibarr',...) DOLAPIKEY. |
| Invoice Ninja | department -> invoicing/billing permission set; accounting/DATEV export; via erp_client_request('invoiceninja',...) X-API-TOKEN. |
| Mail (Stalwart) | personal mailbox empNNN@ + department mailing list/shared mailbox (management@/accounting@/marketing@/service@/gastro@/entertainment@/tech-facility@); membership = department members. |
| Team Chat (NC Talk) | department channel + operational role rooms; membership = effective groups; via talk_client.php (flag 'talk'). |
All pushes guarded by integration_enabled(<flag>) + per-instance IsActive; OFF => no-op log line, core unaffected.
Conflicts logged to AenderungsLog (iam_conflict) + ServiceSyncLog. Never create local staff passwords.

## 6. LDIF template files (NEW/changed, each <550 ln; chunked)
- ldap/templates/00_structure.ldif.tpl: ADD ou=departments, ou=roles OUs (+ keep people/services/groups-alias).
- ldap/templates/15_departments.ldif.tpl (NEW): 6 department groups.
- ldap/templates/16_roles.ldif.tpl (NEW): 60 role groups (structural uniqueMember = svc placeholder).
- ldap/templates/20_staff.ldif.tpl (NEW): super_admin + qa01/qa02 (3 fixed entries).
- ldap/templates/21_emp_001_125.ldif.tpl + 22_emp_126_250.ldif.tpl (NEW, generated chunks <=550 ln each).
- ldap/templates/05_acl.ldif.tpl: ACLs for ou=departments/ou=roles (svc_webapp rw, svc_nextcloud ro).
- bin/ldap-render.sh: render new templates; bin/ldap-reset.sh --yes: rebuild. bin/db-sync-credentials.sh: sync.
