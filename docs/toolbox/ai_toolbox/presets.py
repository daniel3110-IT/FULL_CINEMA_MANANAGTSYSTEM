"""Cinema-ready aspect-ratio and media presets (immutable constants)."""

from __future__ import annotations

from dataclasses import dataclass


@dataclass(frozen=True)
class Preset:
    """A named target dimension preset for generated media."""

    name: str
    ratio_w: int
    ratio_h: int
    default_w: int
    default_h: int
    use_case: str


PRESETS: dict[str, Preset] = {
    "movie_poster": Preset(
        "movie_poster", 2, 3, 1080, 1620, "Movie poster (2:3 portrait)"
    ),
    "display_landscape": Preset(
        "display_landscape", 16, 9, 1920, 1080, "Digital signage display (16:9)"
    ),
    "display_portrait": Preset(
        "display_portrait", 9, 16, 1080, 1920, "Portrait touch/kiosk display (9:16)"
    ),
    "marketing_banner": Preset(
        "marketing_banner", 21, 9, 2560, 1097, "Ultra-wide marketing banner (21:9)"
    ),
}

DEFAULT_PRESET = "movie_poster"


def resolve_preset(spec: str) -> tuple[int, int]:
    """Resolve ``spec`` to ``(width, height)``.

    Accepts either a preset name (``movie_poster``) or explicit dimensions
    (``1280x720``). Raises ``ValueError`` on unknown input.
    """
    spec = (spec or "").strip().lower()
    if spec in PRESETS:
        p = PRESETS[spec]
        return (p.default_w, p.default_h)
    if "x" in spec:
        parts = spec.split("x", 1)
        try:
            w, h = int(parts[0]), int(parts[1])
        except ValueError as exc:
            raise ValueError(f"Invalid dimensions: {spec!r}") from exc
        if w <= 0 or h <= 0:
            raise ValueError(f"Dimensions must be positive: {spec!r}")
        return (w, h)
    raise ValueError(f"Unknown preset: {spec!r} (known: {', '.join(PRESETS)})")


def scale_to_fit(width: int, height: int, max_w: int, max_h: int) -> tuple[int, int]:
    """Scale ``width``/``height`` down to fit within ``max_w``/``max_h`` (ratio kept)."""
    if width <= max_w and height <= max_h:
        return width, height
    factor = min(max_w / width, max_h / height)
    return max(1, round(width * factor)), max(1, round(height * factor))


def preset_names() -> list[str]:
    """Return the list of available preset names."""
    return list(PRESETS.keys())
