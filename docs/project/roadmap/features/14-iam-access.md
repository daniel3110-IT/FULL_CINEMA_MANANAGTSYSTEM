# IAM: Sign-In, Roles, Permissions

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| IAM-001 | Staff sign-in | Staff sign in with their directory account. The audit passed 1,012 of 1,012. | `login.php` | P1 | exists |
| IAM-002 | Customer sign-in | Customers sign in with e-mail or user name. The audit passed 60 of 69. | `login.php` | P1 | partial |
| IAM-003 | One sign-in form | The form finds the account type itself, or the two tabs explain the difference. Decision needed. | `login.php` | P2 | partial |
| IAM-004 | Same error text | A wrong name and a wrong password give the same message. | `login.php` | P1 | partial? |
| IAM-005 | Lock after attempts | Five failures lock the address for 15 minutes. | `login_attempts` | P1 | exists |
| IAM-006 | Unlock by staff | An administrator removes a lock and the action is logged. | IAM-005 | P2 | new |
| IAM-007 | Return to the page | After sign-in the person lands on the page they wanted. | `redirect_nach_login()` | P2 | partial |
| IAM-008 | Single sign-on | One sign-in opens website, staff area, till and control. | `sso_client.php` | P2 | partial |
| IAM-009 | Hand-over token | The token between systems works once and for a short time. | `sso.php` | P1 | partial? |
| IAM-010 | Sign-out everywhere | Signing out ends all connected sessions. | `logout.php` | P1 | partial |
| IAM-011 | Reachable address | Sign-out never leads to a host name that browsers cannot open. | `sso_endpoints.php` | P1 | partial |
| IAM-012 | Session length | The length is set per area. Today it is 4 hours everywhere, also at shared tills. | `session.php` | P1 | partial |
| IAM-013 | Notice before expiry | A notice appears 2 minutes before the session ends, and input is kept. | IAM-012 | P2 | new |
| IAM-014 | My devices | A person sees active sessions and ends them. | MEM-008 | P2 | new |
| IAM-015 | Second factor for managers | Accounts with full rights need a second factor. | Authentik | P1 | new |
| IAM-016 | Passkeys | Staff can sign in with a passkey. | IAM-015 | P4 | new |
| IAM-017 | PIN at the till | A PIN identifies the cashier but opens no other area. | POS-018 | P2 | new |
| IAM-018 | Confirm again | Refunds, role changes and exports ask for the password again. | `rbac_map.php` | P1 | new |
| IAM-019 | Four eyes | Chosen actions need a second person. | IAM-018 | P3 | new |
| IAM-020 | Role list | Roles show name, purpose and permissions in both languages. | `roles` | P1 | partial |
| IAM-021 | Permission per page | Every staff page names its permission; unknown pages are refused. | `seiten_recht_map()` | P1 | exists |
| IAM-022 | Permission per action | Reading, changing, deleting and exporting are separate. | `role_permissions` | P1 | partial |
| IAM-023 | Full access is rare | Full rights go to few people, and the list is checked every quarter. | role `mgmt` | P1 | new |
| IAM-024 | Small manager roles | Programme, food, marketing and finance managers have their own roles. | `roles` | P1 | partial |
| IAM-025 | Read-only role | An auditor can open pages but change nothing. | `auditor.readonly` | P1 | partial |
| IAM-026 | Check on every change | Every change checks the permission again on the server. | `darf_schreiben()` | P1 | partial |
| IAM-027 | Test as role | An administrator sees the menu of a role without signing in as a person. | `mgmt_meganav_build()` | P2 | new |
| IAM-028 | Who may do this | For each permission all people are listed. | `member_roles` | P2 | new |
| IAM-029 | Why denied | The refusal page names the missing permission and a contact. | `requireRecht()` | P2 | partial |
| IAM-030 | Refusal page language | The refusal page exists in both languages. Today it is German. | `requireRecht()` | P2 | new |
| IAM-031 | Temporary rights | Extra rights end on a set date. | `member_roles` | P2 | new |
| IAM-032 | Substitution | A person takes over tasks during leave. | IAM-031 | P3 | new |
| IAM-033 | Groups to roles | The link between directory groups and roles is shown. | `admin_iam_roles` | P1 | partial |
| IAM-034 | Role differences | Differences between directory and database are listed daily. | IAM-033 | P1 | partial |
| IAM-035 | Joining and leaving | Accounts follow the start and end of employment. | STF-009 | P1 | new |
| IAM-036 | Unused accounts | Staff accounts unused for 90 days are listed. | `login_attempts` | P2 | new |
| IAM-037 | Emergency account | One local account works without the directory; its use is reported. | `ensure_webadmin.php` | P1 | partial |
| IAM-038 | Service accounts | Technical accounts have an owner and purpose. | LDAP | P2 | new |
| IAM-039 | Directory with TLS | The connection to the directory is encrypted in production. | LDAP | P1 | partial? |
| IAM-040 | Test accounts | Each role has one test account with only this role. | `dev_and_test/credentials` | P1 | partial |
| IAM-041 | No test accounts live | Test accounts cannot exist in production. A check blocks the release. | `members.account_mode` | P1 | new |
| IAM-042 | Password rules | At least 10 characters; known weak passwords are refused. | `passwort_hashen()` | P1 | partial |
| IAM-043 | Password storage | Passwords are stored with argon2id. | `passwort_hashen()` | P1 | exists |
| IAM-044 | Secure cookie | Cookies are sent only over HTTPS in production. | `session_cookie_secure()` | P1 | exists |
| IAM-045 | Form protection | Every form that changes data has a valid token. A test covers all pages. | `csrf_verify()` | P1 | partial |
| IAM-046 | Expired form | An expired form explains what happened and keeps the input. | IAM-045 | P2 | new |
| IAM-047 | Security headers | All answers carry the agreed headers. | Apache vhost | P1 | partial? |
| IAM-048 | Script rules | Only own scripts run. Inline scripts are moved to files first. | IAM-047 | P2 | new |
| IAM-049 | Uploads | Uploaded files are checked for type and size and never executed. | `app/media` | P1 | partial? |
| IAM-050 | Action log | Changes show person, time, object, old and new value. | `audit_log` | P1 | partial |
| IAM-051 | Log protection | Log entries cannot be changed or deleted by the application. | `audit_log` | P1 | new |
| IAM-052 | Log search | The log is filtered by person, object and period. | `audit_log` | P2 | partial? |
| IAM-053 | Unusual sign-ins | Many failures or unusual times are reported. | `login_attempts` | P3 | new |
| IAM-054 | Kiosk account | A kiosk account opens only kiosk pages. | `kiosk_routen()` | P1 | partial |
| IAM-055 | Device tokens | Device tokens expire and can be blocked. | `device_tokens` | P1 | partial |
| IAM-056 | Separate areas | A session of one area is not valid in another without hand-over. | `session.php` | P1 | exists |
| IAM-057 | Data access request | All data of a person is exported within a day. | MEM-012 | P1 | new |
| IAM-058 | Deletion rules | Each type of data has a storage period. Legal check needed. | MEM-011 | P1 | new |
| IAM-059 | Support access | Support sees customer data only with a reason, and this is logged. | `audit_log` | P2 | new |
| IAM-060 | Permission test | An automatic test opens every page with every role and compares the result. | `e2e_rbac.sh` | P1 | partial |
