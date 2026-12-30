"""Media type vocabulary for the Generation workspace.

Model IDs are entered manually in the Generation view (no model catalog
dropdown). This module keeps the shared media types used by the Media Type
selector, the Advanced Options panel and the preset loader.
"""

from __future__ import annotations

MEDIA_TYPES: tuple[str, ...] = ("image", "video", "audio", "sound")
MEDIA_TYPE_LABELS: dict[str, str] = {
    "image": "Image",
    "video": "Video",
    "audio": "Audio",
    "sound": "Sound / SFX",
}
