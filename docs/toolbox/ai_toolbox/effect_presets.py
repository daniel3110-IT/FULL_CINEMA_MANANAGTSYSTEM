"""Visual effect presets (Higgsfield-style) — prompt fragments for video jobs.

Each preset maps a slug to ``(label, prompt_fragment)``; composed by
``creative_prompts.video_prompt_with_presets`` (GUI video section + CLI
``--effect <slug>``).
"""

from __future__ import annotations

EFFECT_PRESETS: dict[str, tuple[str, str]] = {
    "bullet_time": ("Bullet Time",
                    "bullet time effect, the action freezes mid-air while the "
                    "camera glides around it"),
    "floating_fall": ("Floating Fall",
                      "dreamlike slow-motion fall, objects floating weightlessly"),
    "high_flip": ("High Flip",
                  "dramatic mid-air flip, camera rolls with the rotation"),
    "smash_and_grab": ("Smash and Grab",
                       "chaotic smash-and-grab energy, fast cuts and flying debris"),
    "street_colossus": ("Street Colossus",
                        "a giant towering figure rises over the city street"),
    "cutout": ("Cutout", "paper cutout style, layered flat shapes with drop shadows"),
    "selfception": ("Selfception",
                    "recursive screen-within-a-screen effect, infinite mirrors"),
    "act_natural": ("Act Natural",
                    "awkward candid documentary moment, natural imperfect action"),
    "world_morphing": ("World Morphing",
                       "the whole environment morphs and melts into new shapes"),
    "burning_man": ("Burning Man",
                    "dramatic burning silhouette, embers and orange glow"),
    "clones": ("Clones", "duplicated clones of the subject appear one by one"),
    "infinite_clones": ("Infinite Clones",
                        "endless mirrored clones of the subject filling the frame"),
    "frozen_in_motion": ("Frozen in Motion",
                         "everything frozen in time except one moving element"),
    "earth_zoom": ("Earth Zoom",
                   "extreme zoom out from the subject to a satellite view of Earth"),
    "comic": ("Comic", "comic-book halftone style with bold outlines and panels"),
    "particles": ("Particles", "swirling glowing particles and sparks around the scene"),
    "moonwalk": ("Moonwalk",
                 "floating moonwalk motion, feet gliding above the ground"),
    "studio_slide": ("Studio Slide",
                     "subject slides across a seamless studio backdrop"),
    "lacewalker": ("Lacewalker",
                   "ornate lace-like patterns flowing and wrapping the subject"),
    "lidar_transition": ("Lidar Transition",
                         "point-cloud LiDAR scan transition, wireframe world reveal"),
    "scrapbook_collage": ("Scrapbook Collage",
                          "animated scrapbook collage, torn paper and tape layers"),
    "pearl_earring": ("Pearl Earring",
                      "classical oil-painting look with soft chiaroscuro light"),
    "fairytale_castle": ("Fairytale Castle",
                         "storybook fairytale castle setting, magical atmosphere"),
    "skatedog": ("Skatedog", "playful dog skateboarding through the scene"),
    "vanish": ("Vanish", "the subject dissolves into particles and disappears"),
    "eyes_in": ("Eyes In", "the world zooms into the subject's eyes and reflections"),
    "melting": ("Melting", "surreal melting effect, surfaces liquefy and drip"),
    "architecture_wave": ("Architecture Wave",
                          "buildings ripple like waves, architecture bending"),
    "agamemnon": ("Agamemnon", "epic ancient-warrior armor transformation"),
    "cyclope": ("Cyclope", "single glowing cyclops eye transformation"),
    "mighty_fighter": ("Mighty Fighter",
                       "heroic fighting-game power aura and impact shockwave"),
    "wild_ride": ("Wild Ride", "rollercoaster-style wild camera ride"),
    "stop_world": ("Stop World",
                   "the world freezes while the camera keeps moving"),
    "fallen_angel": ("Fallen Angel",
                     "dark angel wings unfold with drifting feathers"),
    "boarding_pass": ("Boarding Pass",
                      "the subject transforms into a boarding pass / travel ticket"),
    "windows": ("Windows",
                "multiple floating window frames pop up around the subject"),
    "palette": ("Palette", "color splash effect, paint palette bursting in color"),
    "blue_depth": ("Blue Depth",
                   "deep blue monochrome dreamscape with layered depth haze"),
    "lsd": ("LSD", "trippy psychedelic color trails and liquid distortions"),
    "tracking": ("Tracking",
                 "AR tracking markers and motion trails locked to the subject"),
    "superstar": ("Superstar",
                  "spotlight superstar entrance with stage lights and confetti"),
    "canvas": ("Canvas", "painted canvas filter, brushstroke animation"),
    "pigeons": ("Pigeons", "a flock of pigeons bursts into the frame"),
}

_NONE_VALUES = {"", "-", "—", "none", "off", "kein preset", "kein", "keine"}


def resolve_effect(value: str | None) -> str | None:
    """Slug for a slug/label (None = unset, '' = unknown value)."""
    text = str(value or "").strip()
    if text.lower() in _NONE_VALUES:
        return None
    low = text.lower()
    if low in EFFECT_PRESETS:
        return low
    for slug, (label, _prompt) in EFFECT_PRESETS.items():
        if label.lower() == low:
            return slug
    return ""


def effect_prompt(value: str | None) -> str | None:
    slug = resolve_effect(value)
    if not slug:
        return None
    return EFFECT_PRESETS[slug][1]


def effect_label(slug: str) -> str:
    entry = EFFECT_PRESETS.get(slug)
    return entry[0] if entry else slug


def effect_labels() -> list[str]:
    return [entry[0] for entry in EFFECT_PRESETS.values()]


def list_effects() -> list[dict[str, str]]:
    return [{"slug": slug, "label": label}
            for slug, (label, _prompt) in EFFECT_PRESETS.items()]

