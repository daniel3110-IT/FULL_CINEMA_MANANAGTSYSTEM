# =============================================================================
# CINEHAUS – custom phpLDAPadmin image (Rev. 44)
#
# Bakes a custom config.php into the osixia image so that:
#   * host/port/base are correct (ldap:389 / dc=cinehaus,dc=local)
#   * users can log in with a bare uid (f.lastname) – no "Invalid DN syntax (34)"
#   * a full-DN fallback server remains (root cn=admin,dc=cinehaus,dc=local)
#
# Build via: docker compose --profile identity up -d --build lam
# =============================================================================
FROM osixia/phpldapadmin:0.9.0

COPY config.php /container/service/phpldapadmin/assets/config/config.php

# Rev. 44a: PHP-FPM has clear_env=yes by default, which strips the container
# environment from FPM workers. config.php reads the search-bind password via
# getenv('LDAP_BIND_PASS') for the "Login per uid" server -> with clear_env=yes
# that is empty and the svc_webapp pre-search fails ("Failed to Authenticate").
# Disable clear_env so the env var reaches the worker.
RUN sed -i 's/^;clear_env = no/clear_env = no/' /etc/php/7.3/fpm/pool.d/www.conf && \
    grep -q '^clear_env = no' /etc/php/7.3/fpm/pool.d/www.conf
