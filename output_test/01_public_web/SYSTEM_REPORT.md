# System Report — Public Web — Cinema Main Page, Memberclub, Customer Account, Visitor Interactive Map

> Generated: 2027-01-01T16:29:07Z · Base URL: `http://localhost:8081`
> Screenshots: 217 PNG · walkthrough logs: 4

## Accounts exercised (browser walkthrough, 1:1 screenshots)

| Account | Steps | Route actions | Status counts | Walkthrough log |
|---|---:|---:|---|---|
| `Test` | 36 | 32 | 200×27 400×3 404×2 | [walkthrough_Test.md](e2e_logs/walkthrough_Test.md) |
| `anon` | 37 | 36 | 200×29 400×3 403×1 404×3 | [walkthrough_anon.md](e2e_logs/walkthrough_anon.md) |
| `mitglied` | 38 | 32 | 200×27 400×3 404×2 | [walkthrough_mitglied.md](e2e_logs/walkthrough_mitglied.md) |
| `test1` | 38 | 32 | 200×26 400×3 403×1 404×2 | [walkthrough_test1.md](e2e_logs/walkthrough_test1.md) |

## Non-200 route actions

| account | route | status |
|---|---|---:|
| Test | film | 400 |
| Test | screening | 400 |
| Test | seats | 400 |
| Test | my_account | 404 |
| Test | employee_profile | 404 |
| anon | screening | 400 |
| anon | seats | 400 |
| anon | account | 403 |
| anon | film | 400 |
| anon | my_account | 404 |
| anon | employee_profile | 404 |
| anon | display | 404 |
| mitglied | film | 400 |
| mitglied | screening | 400 |
| mitglied | seats | 400 |
| mitglied | my_account | 404 |
| mitglied | employee_profile | 404 |
| test1 | film | 400 |
| test1 | screening | 400 |
| test1 | seats | 400 |
| test1 | member | 403 |
| test1 | my_account | 404 |
| test1 | employee_profile | 404 |

## Console errors (>0)

| account | route | count |
|---|---|---:|
| Test | film | 1 |
| Test | screening | 1 |
| Test | seats | 1 |
| Test | my_account | 1 |
| Test | employee_profile | 1 |
| anon | screening | 1 |
| anon | seats | 1 |
| anon | account | 1 |
| anon | film | 1 |
| anon | my_account | 1 |
| anon | employee_profile | 1 |
| anon | display | 1 |
| mitglied | film | 1 |
| mitglied | screening | 1 |
| mitglied | seats | 1 |
| mitglied | my_account | 1 |
| mitglied | employee_profile | 1 |
| test1 | film | 1 |
| test1 | screening | 1 |
| test1 | seats | 1 |
| test1 | member | 1 |
| test1 | my_account | 1 |
| test1 | employee_profile | 1 |

