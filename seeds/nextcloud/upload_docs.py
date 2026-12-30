"""Upload generated business documents to structured Nextcloud team folders."""
from __future__ import annotations

from pathlib import Path

from .client import NextcloudClient

# Team folder tree created before upload (parents first).
FOLDER_TREE = [
    "Geschäftsführung",
    "Geschäftsführung/Verträge",
    "Geschäftsführung/Budgetplanung",
    "Theaterleitung",
    "Theaterleitung/Veranstaltungen",
    "Vertrieb Events",
    "Vertrieb Events/Angebote",
    "Buchhaltung",
    "Buchhaltung/Rechnungen",
    "Technik",
    "Technik/Ausstattung",
]

# Document extension -> target team folder mapping
UPLOAD_MAPPING = {
    "pdf": "Vertrieb Events/Angebote",
    "docx": "Theaterleitung/Veranstaltungen",
    "xlsx": "Buchhaltung/Rechnungen",
    "pptx": "Geschäftsführung/Budgetplanung",
    "eml": "Geschäftsführung/Verträge",
}


def upload_documents(client: NextcloudClient, docs_dir: Path) -> dict:
    """Creates the folder tree, then uploads every generated document."""
    docs_dir = Path(docs_dir)
    folders: list[dict] = []
    for folder in FOLDER_TREE:
        result = client.create_directory(folder)
        folders.append({
            "path": folder,
            "ok": result["ok"],
            "error": result.get("error"),
        })

    uploads: list[dict] = []
    if docs_dir.exists():
        for doc_file in sorted(docs_dir.iterdir()):
            if not doc_file.is_file():
                continue
            ext = doc_file.suffix.lstrip(".").lower()
            target = UPLOAD_MAPPING.get(ext)
            if not target:
                continue
            remote_path = f"{target}/{doc_file.name}"
            result = client.upload_file(doc_file, remote_path)
            uploads.append({
                "file": doc_file.name,
                "remote_path": remote_path,
                "ok": result["ok"],
                "error": result.get("error"),
            })
    return {"folders": folders, "uploads": uploads}
