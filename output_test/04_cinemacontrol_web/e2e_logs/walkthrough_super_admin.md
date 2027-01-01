# E2E Walkthrough — CinemaControl WEB — Account `super_admin`

> Generated: 2027-01-01T16:09:41Z · Base URL: `http://localhost:8100` · Browser: Chrome 159 headless (CDP) · Viewport 1920x1080
> Every step below has exactly one paired screenshot (1:1 protocol).

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open login screen | `http://localhost:8100/?seite=login` | 200 | [0001_login_screen.png](../screenshots/super_admin/0001_login_screen.png) | title='Anmelden – CINEHAUS' pw_field=True |
| 2 | Fill credentials (username=super_admin, password=***) | `http://localhost:8100/?seite=login` | True | [0002_login_filled.png](../screenshots/super_admin/0002_login_filled.png) | fill_result={'ok': True} |
| 3 | Submit login form | `http://localhost:8100/index.php?seite=cinema_control` | 200 | [0003_after_login.png](../screenshots/super_admin/0003_after_login.png) | clicked=clicked logged_in=True title='CinemaControlSystem Center – CINEHAUS' |
| 4 | Navigate route: cinema_control | `http://localhost:8100/?seite=cinema_control` | 200 | [0004_cinema_control.png](../screenshots/super_admin/0004_cinema_control.png) | title='CinemaControlSystem Center – CINEHAUS' links=13 forms=2 details=1 overflow=0px console_errors=0 |
| 5 | Navigate route: login | `http://localhost:8100/?seite=login` | 200 | [0005_login.png](../screenshots/super_admin/0005_login.png) | title='Anmelden – CINEHAUS' links=6 forms=1 details=0 overflow=0px console_errors=0 |
| 6 | Logout (GET ?seite=logout) | `http://localhost:8100/?seite=logout` | 404 | [0006_logout.png](../screenshots/super_admin/0006_logout.png) | url_after=http://localhost:8100/index.php?seite=home has_pw=False |
