# E2E Walkthrough — Dolibarr (:8092)

> Generated: 2027-01-01T16:10:53Z · Base URL: `http://localhost:8092` · Chrome 159 CDP · 1920x1080
> Every step below has exactly one paired screenshot (1:1 protocol).

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open landing page | `http://localhost:8092/` | 200 | [0001_landing.png](../screenshots/0001_landing.png) | title='Benutzername @ 24.0.4' url=http://localhost:8092/ |
| 2 | Open login page | `http://localhost:8092/index.php` | 200 | [0002_login_page.png](../screenshots/0002_login_page.png) | title='Benutzername @ 24.0.4' url=http://localhost:8092/index.php |
| 3 | Open login screen (attempt 10) | `http://localhost:8092/index.php` | 200 | [0010_login_screen.png](../screenshots/0010_login_screen.png) | title='Benutzername @ 24.0.4' url=http://localhost:8092/index.php |
| 4 | Fill credentials (user=admin, pw=***) | `http://localhost:8092/index.php` | filled | [0011_login_filled.png](../screenshots/0011_login_filled.png) | result=filled |
| 5 | Submit login form | `http://localhost:8092/index.php?mainmenu=home` | 0 | [0012_after_login.png](../screenshots/0012_after_login.png) | title='Start - Dolibarr 24.0.4' url=http://localhost:8092/index.php?mainmenu=home |
| 6 | Return to landing page (final state) | `http://localhost:8092/` | 200 | [0099_final_landing.png](../screenshots/0099_final_landing.png) | title='Start - Dolibarr 24.0.4' url=http://localhost:8092/ |
