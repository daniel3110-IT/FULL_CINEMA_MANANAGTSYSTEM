"""Create department groups in Nextcloud via the OCS Provisioning API."""
from __future__ import annotations

from .client import NextcloudClient

# group_id (ASCII, OCS-safe) -> German display name for docs and the manifest
DEPARTMENT_GROUPS = [
    ("geschaeftsfuehrung", "Geschäftsführung"),
    ("theaterleitung", "Theaterleitung"),
    ("vertrieb_events", "Vertrieb Events"),
    ("buchhaltung", "Buchhaltung"),
    ("technik", "Technik"),
]


def provision_groups(client: NextcloudClient, admin_user: str) -> dict:
    """Creates the 5 department groups; best-effort adds the admin user.

    OCS status code 102 ("group already exists") is treated as success so
    that re-runs stay idempotent.
    """
    results: list[dict] = []
    for group_id, display_name in DEPARTMENT_GROUPS:
        created = client.create_group(group_id)
        already_exists = (not created["ok"]) and created.get("status") == 102
        is_ok = bool(created["ok"] or already_exists)
        admin_added = False
        if is_ok:
            added = client.add_user_to_group(admin_user, group_id)
            admin_added = bool(added["ok"])
        results.append({
            "group_id": group_id,
            "display_name": display_name,
            "ok": is_ok,
            "already_exists": already_exists,
            "admin_added": admin_added,
            "error": created.get("error"),
        })
    return {"groups": results}
