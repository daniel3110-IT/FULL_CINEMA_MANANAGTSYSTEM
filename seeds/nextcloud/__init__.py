"""Nextcloud provisioning — groups, Teams, Deck boards, WebDAV uploads."""
from .client import NextcloudClient
from .provision_deck import provision_deck
from .provision_groups import DEPARTMENT_GROUPS, provision_groups
from .provision_teams import DEPARTMENT_TEAMS, provision_teams
from .upload_docs import FOLDER_TREE, UPLOAD_MAPPING, upload_documents

__all__ = [
    "NextcloudClient",
    "DEPARTMENT_GROUPS",
    "provision_groups",
    "DEPARTMENT_TEAMS",
    "provision_teams",
    "provision_deck",
    "FOLDER_TREE",
    "UPLOAD_MAPPING",
    "upload_documents",
]
