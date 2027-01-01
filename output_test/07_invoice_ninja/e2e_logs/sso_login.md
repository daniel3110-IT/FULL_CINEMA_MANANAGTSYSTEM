# Invoice Ninja — Login via Authentik OIDC SSO

> Generated 2027-01-01T17:02:10Z · Chrome CDP 9334 with `--host-resolver-rules='MAP authentik-server 127.0.0.1'`

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open Invoice Ninja login | `http://localhost:8093/login` | 200 | [sso_001_login.png](../screenshots/sso_001_login.png) | title='Invoice Ninja: Login' |
| 2 | Click 'Sign in with Authentik SSO' | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dcinehaus-invoiceninja%26redirect_uri%3Dhttp%253A%252F%252Flocalhost%253A8093%252Fauth%252Foidc%26scope%3Dopenid%2Bprofile%2Bemail%2Bopenid%2Bprofile%2Bemail%26response_type%3Dcode%26state%3DQWIGuprwdKmUIOmIcK3eSKpOY9yXTrGEdHAetWKM%26code_challenge%3DgRx8_XM17bzCV_vwk5ubkydq0yCGp4aaPlUesHugHQQ%26code_challenge_method%3DS256` | clicked | [sso_002_authentik.png](../screenshots/sso_002_authentik.png) | result=clicked:Sign in with Authentik SSO title='Welcome to authentik! - authentik' body= |


## Full SSO login attempt (uid/password)

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open IN login page | `http://localhost:8093/login` | 200 | [sso_010_login.png](../screenshots/sso_010_login.png) | Invoice Ninja: Login |
| 2 | SSO redirect to Authentik flow | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | flow | [sso_011_authentik_flow.png](../screenshots/sso_011_authentik_flow.png) | title='Welcome to authentik! - authentik' |
| 3 | Authentik: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | no_btn | [sso_013_stage0.png](../screenshots/sso_013_stage0.png) | title='Welcome to authentik! - authentik' |
| 4 | Authentik: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | no_btn | [sso_013_stage1.png](../screenshots/sso_013_stage1.png) | title='Welcome to authentik! - authentik' |
| 5 | Authentik: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | no_btn | [sso_013_stage2.png](../screenshots/sso_013_stage2.png) | title='Welcome to authentik! - authentik' |
| 6 | Authentik: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | no_btn | [sso_013_stage3.png](../screenshots/sso_013_stage3.png) | title='Welcome to authentik! - authentik' |
| 7 | Authentik: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | no_btn | [sso_013_stage4.png](../screenshots/sso_013_stage4.png) | title='Welcome to authentik! - authentik' |
| 8 | Authentik: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | no_btn | [sso_013_stage5.png](../screenshots/sso_013_stage5.png) | title='Welcome to authentik! - authentik' |
| 9 | After SSO flow — final state | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fclient_id%3Dc` | final | [sso_020_after_flow.png](../screenshots/sso_020_after_flow.png) | title='Welcome to authentik! - authentik' body= |


## SSO login — shadow-DOM flow (successful path)

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open Invoice Ninja login | `http://localhost:8093/login` | 200 | [sso_030_login.png](../screenshots/sso_030_login.png) | Invoice Ninja: Login |
| 2 | Click SSO → Authentik flow | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | flow | [sso_031_authentik_flow.png](../screenshots/sso_031_authentik_flow.png) | title='Welcome to authentik! - authentik' |
| 3 | Authentik shadow: submit username 'super_admin' | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | ok | [sso_032_uid0.png](../screenshots/sso_032_uid0.png) | title='Welcome to authentik! - authentik' |
| 4 | Authentik shadow: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | ok | [sso_033_pw1.png](../screenshots/sso_033_pw1.png) | title='Welcome to authentik! - authentik' |
| 5 | Authentik shadow: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | ok | [sso_033_pw2.png](../screenshots/sso_033_pw2.png) | title='Welcome to authentik! - authentik' |
| 6 | Authentik shadow: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | ok | [sso_033_pw3.png](../screenshots/sso_033_pw3.png) | title='Welcome to authentik! - authentik' |
| 7 | Authentik shadow: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | ok | [sso_033_pw4.png](../screenshots/sso_033_pw4.png) | title='Welcome to authentik! - authentik' |
| 8 | Authentik shadow: submit password | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | ok | [sso_033_pw5.png](../screenshots/sso_033_pw5.png) | title='Welcome to authentik! - authentik' |
| 9 | After SSO flow — final state | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | final | [sso_040_after_flow.png](../screenshots/sso_040_after_flow.png) | title='Welcome to authentik! - authentik' body= |


## SSO login — shadow-DOM flow (successful path)

| Step | Action | URL | HTTP | Screenshot | Notes |
|---:|---|---|---:|---|---|
| 1 | Open Invoice Ninja login | `http://localhost:8093/login` | 200 | [sso_030_login.png](../screenshots/sso_030_login.png) | Invoice Ninja: Login |
| 2 | Click SSO → Authentik flow | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | flow | [sso_031_authentik_flow.png](../screenshots/sso_031_authentik_flow.png) | title='Welcome to authentik! - authentik' |
| 3 | Authentik shadow: submit username 'sso_super_admin' | `http://authentik-server:9000/if/flow/default-authentication-flow/?next=%2Fapplication%2Fo%2Fauthorize%2F%3Fcli` | ok | [sso_032_uid0.png](../screenshots/sso_032_uid0.png) | title='Welcome to authentik! - authentik' |
| 4 | Authentik shadow: submit password | `http://localhost:8093/dashboard` | ok | [sso_033_pw1.png](../screenshots/sso_033_pw1.png) | title='Invoice Ninja: Dashboard' |
| 5 | After SSO flow — final state | `http://localhost:8093/dashboard` | final | [sso_040_after_flow.png](../screenshots/sso_040_after_flow.png) | title='Invoice Ninja: Dashboard' body=Untitled Company Dashboard Clients Products Invoices Recurring Invoices Payments Quotes Credits Proj |
