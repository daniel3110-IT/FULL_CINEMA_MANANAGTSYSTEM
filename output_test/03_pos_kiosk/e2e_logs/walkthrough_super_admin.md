# E2E Walkthrough — POS Kiosk — Account `super_admin`

> Generated: 2027-01-01T16:09:35Z · Base URL: `http://localhost:8099` · Browser: Chrome 159 headless (CDP) · Viewport 1920x1080
> Every step below has exactly one paired screenshot (1:1 protocol).

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open login screen | `http://localhost:8099/?seite=login` | 200 | [0001_login_screen.png](../screenshots/super_admin/0001_login_screen.png) | title='Anmelden – CINEHAUS' pw_field=True |
| 2 | Fill credentials (username=super_admin, password=***) | `http://localhost:8099/?seite=login` | True | [0002_login_filled.png](../screenshots/super_admin/0002_login_filled.png) | fill_result={'ok': True} |
| 3 | Submit login form | `http://localhost:8099/index.php?seite=admin_pos` | 200 | [0003_after_login.png](../screenshots/super_admin/0003_after_login.png) | clicked=clicked logged_in=True title='Kassensystem – CINEHAUS' |
| 4 | Navigate route: pos | `http://localhost:8099/?seite=pos` | 404 | [0004_pos.png](../screenshots/super_admin/0004_pos.png) | title='' links=1 forms=0 details=0 overflow=0px console_errors=2 |
| 5 | Navigate route: kiosk | `http://localhost:8099/?seite=kiosk` | 200 | [0005_kiosk.png](../screenshots/super_admin/0005_kiosk.png) | title='Self-Service Kiosk – CINEHAUS' links=4 forms=0 details=1 overflow=0px console_errors=0 |
| 6 | Navigate route: login | `http://localhost:8099/?seite=login` | 200 | [0006_login.png](../screenshots/super_admin/0006_login.png) | title='Anmelden – CINEHAUS' links=3 forms=1 details=0 overflow=0px console_errors=0 |
| 7 | Logout (GET ?seite=logout) | `http://localhost:8099/?seite=logout` | 404 | [0007_logout.png](../screenshots/super_admin/0007_logout.png) | url_after=http://localhost:8099/index.php?seite=home has_pw=False |
