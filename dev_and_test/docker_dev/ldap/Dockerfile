# =============================================================================
# CINEHAUS dev LDAP – Image mit eingebautem Bootstrap-LDIF (Rev. 40)
#
# Die von docker/dev/bin/ldap-render.sh aus ldap/templates/*.ldif.tpl + .env
# erzeugten LDIFs (ldap/generated/) werden INS IMAGE kopiert, statt sie nach
# /container/service/slapd/assets/config/bootstrap/ldif/custom zu bind-mounten.
#
# Grund (Rev. 37/38/39): Der osixia-Startup (image/service/slapd/startup.sh)
# beginnt mit
#   chown -R openldap:openldap /var/lib/ldap /etc/ldap /container/service/slapd
# und laeuft mit `set -e`. Auf einem Bind-Mount scheitert dieses chown
# (read-only mount in Rev. 37, nicht mappbare UIDs in Rev. 39) -> Container
# Exit 1, ohne dass slapd je startet. Im Image (Overlay-FS) ist der Pfad
# chownbar, der Container veraendert keine Host-Dateien mehr und es gibt
# keine UID-/NFS-/VirtioFS-Abhaengigkeit.
#
# WICHTIG: Vor `docker compose up -d --build` muss ldap-render.sh gelaufen sein
# (erledigt preflight.sh und der Control Center-Start automatisch).
# =============================================================================
FROM osixia/openldap:1.5.0

# /container/service/slapd/assets/config/bootstrap/ldif/custom existiert im
# Basis-Image (mit einer README.md). COPY fuegt die gerenderten LDIFs hinzu.
COPY generated/ /container/service/slapd/assets/config/bootstrap/ldif/custom/

# Der osixia-Startup schreibt die Bootstrap-LDIFs per `sed -i` um
# ({{ LDAP_BASE_DN }} etc.) – dazu muss openldap die Dateien lesen/schreiben
# koennen. 0640 genuegt dafuer (chown macht startup.sh selbst).
RUN chmod 0640 /container/service/slapd/assets/config/bootstrap/ldif/custom/*.ldif