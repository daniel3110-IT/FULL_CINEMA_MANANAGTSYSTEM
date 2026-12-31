"""Provision Nextcloud Teams (Circles) from the OpenLDAP department plan.

Department names follow docs/reference/site_and_facility/ldap/07_ldap_departments.md
(the 6 LDAP areas). Members come from the LDAP department memberships
(ldap_department_members.json, produced by the LDAP member dump).
"""
from __future__ import annotations

import json
from pathlib import Path

from .client import NextcloudClient

# LDAP department key -> German Team display name (07_ldap_departments.md)
DEPARTMENT_TEAMS = [
    ("dept_executive_admin_backoffice", "Führung & Verwaltung"),
    ("dept_marketing_events_b2b", "Marketing, Events & B2B"),
    ("dept_front_of_house_service", "Einlass & Gästeservice"),
    ("dept_gastronomy_hospitality", "Gastronomie & Hospitality"),
    ("dept_entertainment_leisure", "Entertainment & Freizeit"),
    ("dept_tech_facility_safety", "Technik, Facility & Sicherheit"),
]
TYPE_USER = 1  # OCA\Circles\Model\Member::TYPE_USER
DEFAULT_BATCH = 100


def _circles_by_name(client: NextcloudClient) -> dict:
    """Existing Circles (Teams) -> {name: circle_id}."""
    res = client.ocs2_request("GET", "apps/circles/circles")
    out: dict = {}
    if res["ok"] and isinstance(res["data"], dict):
        circles = res["data"].get("ocs", {}).get("data", []) or []
        for circle in circles:
            if isinstance(circle, dict) and circle.get("name") and circle.get("id"):
                out[str(circle["name"])] = str(circle["id"])
    return out


def _member_fields(uids: list) -> list:
    """PHP bracket-notation form fields for the membersAdd endpoint."""
    fields: list = []
    for i, uid in enumerate(uids):
        fields.append((f"members[{i}][id]", str(uid)))
        fields.append((f"members[{i}][type]", str(TYPE_USER)))
    return fields


def provision_teams(client: NextcloudClient, members_file: Path,
                    batch_size: int = DEFAULT_BATCH) -> dict:
    """Creates the 6 department Teams and adds the LDAP accounts as members."""
    data = json.loads(Path(members_file).read_text(encoding="utf-8"))
    existing = _circles_by_name(client)
    teams: list[dict] = []

    for key, name in DEPARTMENT_TEAMS:
        uids = list((data.get(key) or {}).get("members") or [])
        cid = existing.get(name)
        created = False
        if not cid:
            res = client.ocs2_request(
                "POST", "apps/circles/circles",
                data={"name": name, "personal": "0", "local": "0",
                      "createTeamFolder": "1"})
            if res["ok"] and isinstance(res["data"], dict):
                inner = res["data"].get("ocs", {}).get("data", {})
                cid = inner.get("id") or inner.get("circleId")
            created = bool(cid)

        row = {"key": key, "name": name, "circle_id": cid,
               "created": created, "members_total": len(uids),
               "members_added": 0, "batch_errors": []}
        if not cid:
            row["error"] = "circle create failed"
            teams.append(row)
            continue

        # description (best effort)
        client.ocs2_request(
            "PUT", f"apps/circles/circles/{cid}/description",
            data={"description":
                  f"Abteilungsteam CINEHAUS – LDAP-Gruppe {key}"})

        # members in batches via the multi endpoint
        for start in range(0, len(uids), batch_size):
            batch = uids[start:start + batch_size]
            mres = client.ocs2_request(
                "POST", f"apps/circles/circles/{cid}/members/multi",
                data=_member_fields(batch))
            if mres["ok"]:
                row["members_added"] += len(batch)
            else:
                row["batch_errors"].append(str(mres.get("error"))[:120])
        teams.append(row)

    return {"teams": teams}
