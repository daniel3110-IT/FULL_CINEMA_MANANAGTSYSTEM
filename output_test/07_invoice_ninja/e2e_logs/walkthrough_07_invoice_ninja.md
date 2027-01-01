# E2E Walkthrough — Invoice Ninja (:8093)

> Generated: 2027-01-01T16:10:44Z · Base URL: `http://localhost:8093` · Chrome 159 CDP · 1920x1080
> Every step below has exactly one paired screenshot (1:1 protocol).

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open landing page | `http://localhost:8093/` | 200 | [0001_landing.png](../screenshots/0001_landing.png) | title='Invoice Ninja: Login' url=http://localhost:8093/login |
| 2 | Open login page | `http://localhost:8093/login` | 200 | [0002_login_page.png](../screenshots/0002_login_page.png) | title='Invoice Ninja: Login' url=http://localhost:8093/login |
| 3 | Open login screen (attempt 10) | `http://localhost:8093/login` | 200 | [0010_login_screen.png](../screenshots/0010_login_screen.png) | title='Invoice Ninja: Login' url=http://localhost:8093/login |
| 4 | Fill credentials (user=admin@cinehaus.local, pw=***) | `http://localhost:8093/login` | fields_missing | [0011_login_filled.png](../screenshots/0011_login_filled.png) | result=fields_missing |
| 5 | Submit login form | `http://localhost:8093/login` | 0 | [0012_after_login.png](../screenshots/0012_after_login.png) | title='Invoice Ninja: Login' url=http://localhost:8093/login |
| 6 | Return to landing page (final state) | `http://localhost:8093/` | 200 | [0099_final_landing.png](../screenshots/0099_final_landing.png) | title='Invoice Ninja: Login' url=http://localhost:8093/login |
