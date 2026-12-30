# 🔐 LDAP ↔ DB Role ↔ Permission ↔ Menu — Mirror Audit (ACT MODE Addendum)

> Companion to `00_MASTER_EXECUTION_PLAN.md` §4 · Executor: deepseek/deepseek-v4.1-flash-1214
> Goal: prove that OpenLDAP staff/groups, DB roles, RBAC permissions and the visible mega-menu
> mirror each other with zero gaps. Execute BEFORE Phase 3 (consolidation must respect gates).
> Outputs: `reports/ldap_rbac_menu_mirror.md` · `logs/rbac_consistency.txt` · `logs/mirror_test.csv`
> · `screenshots/menu_mirrors_{mgmt,staff,kunde}.png` (each file < 350 lines).

## 0. Architecture — the mirror chain (verified in code)

```
LDAP OU=groups (ou=roles / ou=departments — AGENT.md Rev.87)
   ↓ login: auth_ldap.php   |   SSO: sso_callback.php (Authentik OIDC)
members.role (kunde|mitarbeiter|mgmt) + auth_source ('lokal'|'ldap') + ldap_uid
   ↓ n:m
member_roles → roles (role_id, key_name, department_id, sort_order)
   ↓ UNION (rechte_laden(), auth.php:489-519)
role_permissions (role_id → permission) ∪ department_permissions (department_id → permission)
   ↓ lookup
seiten_recht_map() (auth.php:361-483) — route key → permission (single source of truth)
   ↓ enforce
route_guard() (auth.php:631-725) — fail-closed: unmapped admin_* route → 403
   ↓ visibility
mgmt_meganav_build() (mgmt_nav_categories.php:243-308) — hat_rolle('mgmt') OR staffFree OR hat_recht()
   ↓
visible mega-menu entries in the Management Center panel
```

| File | Role in the chain |
|---|---|
| app/includes/ldap_client.php | OpenLDAP client (ldap_connect lines 140/373; group lookup) |
| app/includes/auth_ldap.php | LDAP login → members upsert (ldap_uid, auth_source='ldap') |
| app/controllers/sso_callback.php | Authentik OIDC callback → role sync for LDAP identities |
| app/includes/auth.php | RBAC core: hat_rolle, hat_recht, rechte_laden, seiten_recht_map, route_guard |
| app/includes/mgmt_nav_categories.php | 8 mega-menu categories + RBAC visibility filter |
| app/includes/management_nav.php | $managementNavConfig — labels/icons/requires gates |

Verified facts:
- hat_rolle hierarchy kunde(0) < mitarbeiter(1) < mgmt(2) (auth.php:196-206).
- hat_recht(): role='mgmt' → short-circuit true (auth.php:522-532).
- staffFree (visible to staff without permission): my_account, admin_launcher, employee_profile,
  facility_map, gallery_vector_map (mgmt_nav_categories.php:254).
- ist_webadmin(): auth_source must be 'lokal'; LDAP identities never webadmin (auth.php:232-249).
- Read-only auditor: darf_schreiben() false when 'auditor.readonly' (auth.php:539-545).

## Step 2b.1 — LDAP group structure inventory
```bash
# client config + group search scope
grep -nE 'host|port|base|dn|group|ou=' app/includes/ldap_client.php | head -30
cat dev_and_test/docker_containers/bin/ldap-render.sh | head -150
find dev_and_test/docker_containers -name '*.ldif' -exec echo '--- {} ---' \; -exec cat {} \;

# live LDAP (if ldap container is up)
docker ps --filter name=ldap --format '{{.Names}} {{.Status}}'
docker exec <ldap-container> ldapsearch -x -H ldap://localhost:389 \
  -D "cn=admin,dc=cinehaus,dc=local" -w "$LDAP_ADMIN_PASSWORD" \
  -b "ou=groups,dc=cinehaus,dc=local" "(objectClass=groupOfNames)" cn member
```
Record: every group DN/CN, member count, referenced users. LDAP offline → mark UNVERIFIED.

## Step 2b.2 — LDAP → DB role mapping
```bash
cat app/controllers/sso_callback.php            # role sync of OIDC identities
grep -B5 -A15 'auth_source' app/includes/auth_ldap.php
grep -B3 -A10 'ldap_uid' app/controllers/sso_callback.php
```
Answer: which LDAP claim/group sets members.role and member_roles rows?

## Step 2b.3 — DB roles & permissions listing
```bash
DB="docker exec cinehaus-db mariadb -u root -p${KINO_DB_ROOT_PASS:-root} cinemagsys --table -e"

$DB "SELECT r.role_id, r.key_name, r.department_id, rp.permission
     FROM roles r LEFT JOIN role_permissions rp ON rp.role_id = r.role_id
     ORDER BY r.key_name, rp.permission;"
$DB "SELECT department_id, permission FROM department_permissions ORDER BY 1,2;"
$DB "SELECT m.member_id, m.email, m.role, m.auth_source, m.ldap_uid,
            GROUP_CONCAT(DISTINCT r.key_name SEPARATOR ', ') AS roles_assigned
     FROM members m
     LEFT JOIN member_roles mr ON mr.member_id = m.member_id
     LEFT JOIN roles r ON r.role_id = mr.role_id
     GROUP BY m.member_id, m.email, m.role, m.auth_source, m.ldap_uid;"
$DB "SELECT COUNT(*) cnt FROM members WHERE auth_source='ldap' AND (ldap_uid IS NULL OR ldap_uid='');"
$DB "SELECT device_type, status, COUNT(*) c FROM devices GROUP BY 1,2;"
```

## Step 2b.4 — Permission → Route → Menu extraction
```bash
# 1) full route→permission map
sed -n '/function seiten_recht_map/,/^}/p' app/includes/auth.php | grep '=>' | \
  sed 's/^[[:space:]]*//' | sort > /tmp/route_perm_map.txt; wc -l /tmp/route_perm_map.txt

# 2) menu gates
grep -E "'requires' *=>" app/includes/management_nav.php | sort | uniq -c | sort -rn

# 3) menu membership per route (example)
grep -c "'admin_system'" app/includes/management_nav.php
```

## Step 2b.5 — Mirror table generator → reports/ldap_rbac_menu_mirror.md
```bash
OUT=output_test/pruefungmanagmnetseite; mkdir -p "$OUT/reports" "$OUT/logs"
{
echo '# LDAP ↔ DB ↔ Menu Mirror Matrix'; echo
echo "> generated: $(date '+%Y-%m-%d %H:%M:%S')"; echo
echo '## L1 LDAP group → DB role → members'; echo '| LDAP group | DB role | members |'; echo '|---|---|---|'
echo '| (from 2b.1/2b.2 — UNVERIFIED if LDAP offline) | | |'
echo; echo '## L2 DB role → permissions'; echo '| role key_name | permissions (role ∪ department) | n |'; echo '|---|---|---|'
docker exec cinehaus-db mariadb -u root -p"${KINO_DB_ROOT_PASS:-root}" cinemagsys -N -e "
  SELECT r.key_name, COALESCE(GROUP_CONCAT(DISTINCT rp.permission ORDER BY rp.permission SEPARATOR ', '),'-'), COUNT(rp.permission)
  FROM roles r LEFT JOIN role_permissions rp ON rp.role_id=r.role_id
  GROUP BY r.role_id, r.key_name ORDER BY r.key_name;" | awk -F'\t' '{printf "| %s | %s | %s |\n",$1,$2,$3}'
echo; echo '## L3 permission → routes → in menu?'; echo '| permission | route | in_menu |'; echo '|---|---|---|'
while read -r line; do
  R=$(echo "$line" | grep -oP "'\K[a-z_]+(?=')" | head -1)
  P=$(echo "$line" | grep -oP "'\K[a-z._]+(?=')" | tail -1)
  N=$(grep -c "'$R'" app/includes/management_nav.php || true)
  V="no"; [ "$N" -gt 0 ] && V="yes"
  echo "| $P | $R | $V |"
done < /tmp/route_perm_map.txt
echo; echo '## L4 menu item → gate → visibility'; echo '| item | requires | staffFree | mgmt | staff | customer |'; echo '|---|---|---|---|---|---|'
echo '| (fill from mgmt_nav_categories.php + role probe 2b.6) | | | | | |'
} > "$OUT/reports/ldap_rbac_menu_mirror.md"
wc -l "$OUT/reports/ldap_rbac_menu_mirror.md"   # must stay < 350
```
(If the loop produces > 350 lines, aggregate L3 per permission with route lists.)

## Step 2b.6 — Live role-visibility probe (→ logs/mirror_test.csv)
```bash
BASE=http://localhost:8081; OUT=output_test/pruefungmanagmnetseite
# 1) login three sessions (mgmt / staff with permissions / plain customer)
for r in mgmt staff kunde; do
  curl -s -c /tmp/s_$r.txt -b /tmp/s_$r.txt -X POST "$BASE/?seite=login" \
    -d "email=<${r}_EMAIL>&password=<${r}_PASS>" -o /dev/null
done
# 2) fetch menu HTML per role + visible route keys
for r in mgmt staff kunde; do
  curl -s -b /tmp/s_$r.txt "$BASE/?seite=management" > /tmp/menu_$r.html
  grep -o 'index\.php?seite=[a-z_]*' /tmp/menu_$r.html | sort -u > /tmp/menu_$r.keys
  wkhtmltoimage --width 1920 --height 1080 --quiet /tmp/menu_$r.html \
    "$OUT/screenshots/menu_mirrors_$r.png" 2>/dev/null || true
done
diff /tmp/menu_mgmt.keys /tmp/menu_staff.keys   # expect staff ⊆ mgmt

# 3) 10 critical routes per role → HTTP code table
echo 'route,mgmt,staff,kunde' > "$OUT/logs/mirror_test.csv"
for rt in admin_system admin_iam admin_groups_roles admin_users admin_films admin_statistics \
          admin_pos admin_sso admin_device_registration admin_marketing; do
  C1=$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/s_mgmt.txt  "$BASE/?seite=$rt")
  C2=$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/s_staff.txt "$BASE/?seite=$rt")
  C3=$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/s_kunde.txt "$BASE/?seite=$rt")
  echo "$rt,$C1,$C2,$C3" >> "$OUT/logs/mirror_test.csv"
done
```
Expected: mgmt = 200 on all; kunde = 403/redirect on admin_*; staff per permission gate.

## Step 2b.7 — Consistency checks (→ logs/rbac_consistency.txt)
```bash
OUT=output_test/pruefungmanagmnetseite
{
echo 'CHECK 1: admin_* pages without seiten_recht_map entry (must be 0)'
for p in app/pages/admin_*.php; do r=$(basename "$p" .php)
  grep -q "'$r'" app/includes/auth.php || echo "  MISSING: $r"; done
echo 'CHECK 2: requires gates not resolvable to a permission'
grep -oP "'requires' => '\K[^']+" app/includes/management_nav.php | sort -u | while read p
  do grep -q "'$p'" app/includes/auth.php || echo "  DEAD GATE: $p"; done
echo 'CHECK 3: LDAP members with empty ldap_uid'
docker exec cinehaus-db mariadb -u root -p"${KINO_DB_ROOT_PASS:-root}" cinemagsys -N -e \
  "SELECT COUNT(*) FROM members WHERE auth_source='ldap' AND (ldap_uid IS NULL OR ldap_uid='');"
echo 'CHECK 4: mgmt short-circuit + webadmin lokal-only guard'
grep -n "=== 'mgmt'" app/includes/auth.php | head -3
grep -n "!== 'lokal'" app/includes/auth.php
echo 'CHECK 5: DB permissions not referenced by any route (dead permissions)'
docker exec cinehaus-db mariadb -u root -p"${KINO_DB_ROOT_PASS:-root}" cinemagsys -N -e \
  "SELECT DISTINCT permission FROM role_permissions UNION SELECT DISTINCT permission FROM department_permissions;" \
  | while read perm; do grep -q "'$perm'" app/includes/auth.php || echo "  DEAD PERM: $perm"; done
} | tee "$OUT/logs/rbac_consistency.txt"
```

## Step 2b.8 — Report template (reports/ldap_rbac_menu_mirror.md, < 350 lines)
1. Summary table — level | component | status | count (L1–L4 + probe)
2. L1–L4 tables from Step 2b.5
3. Inconsistencies — severity, evidence (file:line / SQL), proposed fix
4. Role probe results — mirror_test.csv summarized (expected: mgmt 200s; kunde 403s)
5. Recommendations — fix missing mappings · remove dead permissions · verify LDAP-DB sync

## Verification checklist (mirror audit = green when all hold)
- [ ] LDAP groups documented (or UNVERIFIED flagged when LDAP container offline)
- [ ] Role → permission table complete (L2)
- [ ] Permission → route → menu chain complete (L3)
- [ ] 10 critical routes role probe done (mirror_test.csv, 30 result cells)
- [ ] rbac_consistency.txt produced; 0 critical or all documented
- [ ] 3 role screenshots exist (menu_mirrors_mgmt/staff/kunde.png, 1920×1080)
- [ ] Mirror report < 350 lines
