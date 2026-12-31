"""Media type vocabulary for the Generation workspace.

Model IDs are entered manually in the Generation view (no model catalog
dropdown). This module keeps the shared media types used by the Media Type
selector, the Advanced Options panel and the preset loader.

Rev. 116: five media types (Feature 1) — Image, Video, Voice (key ``audio``,
backward compatible), Sound / SFX and Music. All five support text-to-X and
reference-to-X inputs (up to 10 reference files each).
"""

from __future__ import annotations

MEDIA_TYPES: tuple[str, ...] = ("image", "video", "audio", "sound", "music")
MEDIA_TYPE_LABELS: dict[str, str] = {
    "image": "Image",
    "video": "Video",
    "audio": "Voice",
    "sound": "Sound / SFX",
    "music": "Music",
}
