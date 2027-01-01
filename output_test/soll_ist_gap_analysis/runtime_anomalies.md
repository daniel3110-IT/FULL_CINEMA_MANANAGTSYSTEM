# Runtime anomalies (non-200 statuses, console errors, overflow)

> Generated 2027-01-01T16:28:12Z

## 01_public_web

| account | step | action | status | notes |
|---|---:|---|---:|---|
| Test | 7 | Navigate route: film | 400 | HTTP 400; console_errors=1 |
| Test | 8 | Navigate route: screening | 400 | HTTP 400; console_errors=1 |
| Test | 9 | Navigate route: seats | 400 | HTTP 400; console_errors=1 |
| Test | 32 | Navigate route: my_account | 404 | HTTP 404; console_errors=1 |
| Test | 33 | Navigate route: employee_profile | 404 | HTTP 404; console_errors=1 |
| anon | 7 | Navigate route: screening | 400 | HTTP 400; console_errors=1 |
| anon | 8 | Navigate route: seats | 400 | HTTP 400; console_errors=1 |
| anon | 19 | Navigate route: account | 403 | HTTP 403; console_errors=1 |
| anon | 26 | Navigate route: film | 400 | HTTP 400; console_errors=1 |
| anon | 34 | Navigate route: my_account | 404 | HTTP 404; console_errors=1 |
| anon | 35 | Navigate route: employee_profile | 404 | HTTP 404; console_errors=1 |
| anon | 36 | Navigate route: display | 404 | HTTP 404; console_errors=1 |
| mitglied | 9 | Navigate route: film | 400 | HTTP 400; console_errors=1 |
| mitglied | 10 | Navigate route: screening | 400 | HTTP 400; console_errors=1 |
| mitglied | 11 | Navigate route: seats | 400 | HTTP 400; console_errors=1 |
| mitglied | 34 | Navigate route: my_account | 404 | HTTP 404; console_errors=1 |
| mitglied | 35 | Navigate route: employee_profile | 404 | HTTP 404; console_errors=1 |
| test1 | 9 | Navigate route: film | 400 | HTTP 400; console_errors=1 |
| test1 | 10 | Navigate route: screening | 400 | HTTP 400; console_errors=1 |
| test1 | 11 | Navigate route: seats | 400 | HTTP 400; console_errors=1 |
| test1 | 32 | Navigate route: member | 403 | HTTP 403; console_errors=1 |
| test1 | 34 | Navigate route: my_account | 404 | HTTP 404; console_errors=1 |
| test1 | 35 | Navigate route: employee_profile | 404 | HTTP 404; console_errors=1 |

## 02_management

| account | step | action | status | notes |
|---|---:|---|---:|---|
| qa01 | 68 | Navigate route: admin_craft | 405 | HTTP 405; console_errors=1 |
| qa02 | 68 | Navigate route: admin_craft | 405 | HTTP 405; console_errors=1 |
| super_admin | 68 | Navigate route: admin_craft | 404 | HTTP 404; console_errors=2 |

## 03_pos_kiosk

| account | step | action | status | notes |
|---|---:|---|---:|---|
| super_admin | 4 | Navigate route: pos | 404 | HTTP 404; console_errors=2 |

## 04_cinemacontrol_web

| account | step | action | status | notes |
|---|---:|---|---:|---|

## 05_kino_display

| account | step | action | status | notes |
|---|---:|---|---:|---|
| anon | 2 | Navigate route: display | 404 | HTTP 404; console_errors=1 |

