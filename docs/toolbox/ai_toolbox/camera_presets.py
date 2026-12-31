"""Camera motion presets (Higgsfield-style) — prompt fragments for video jobs.

Each preset maps a slug to ``(label, group, prompt_fragment)``. The fragment
is appended to the user prompt by ``creative_prompts.video_prompt_with_presets``
(GUI video section + CLI ``--camera <slug>``).
"""

from __future__ import annotations

CAMERA_PRESETS: dict[str, tuple[str, str, str]] = {
    # --- zoom -----------------------------------------------------------
    "crash_zoom_in": ("Crash Zoom In", "zoom",
                      "rapid crash zoom into the subject, aggressive push-in"),
    "crash_zoom_out": ("Crash Zoom Out", "zoom",
                       "rapid crash zoom out, the subject snaps away from camera"),
    "rapid_zoom_in": ("Rapid Zoom In", "zoom",
                      "fast smooth zoom in toward the subject"),
    "rapid_zoom_out": ("Rapid Zoom Out", "zoom",
                       "fast smooth zoom out revealing the surroundings"),
    "zoom_in": ("Zoom In", "zoom", "slow cinematic zoom in"),
    "zoom_out": ("Zoom Out", "zoom", "slow cinematic zoom out"),
    "dolly_zoom_in": ("Dolly Zoom In", "zoom",
                      "vertigo dolly zoom, background stretches while the "
                      "subject stays fixed"),
    "dolly_zoom_out": ("Dolly Zoom Out", "zoom",
                       "reverse vertigo dolly zoom, background compresses"),
    "super_dolly_in": ("Super Dolly In", "zoom",
                       "ultra-fast super dolly push-in on the subject"),
    "super_dolly_out": ("Super Dolly Out", "zoom",
                        "ultra-fast super dolly pull-back"),
    "yoyo_zoom": ("YoYo Zoom", "zoom",
                  "yoyo zoom in then out in one continuous move"),
    # --- dolly / truck ----------------------------------------------------
    "dolly_in": ("Dolly In", "dolly", "steady dolly move toward the subject"),
    "dolly_out": ("Dolly Out", "dolly", "steady dolly move away from the subject"),
    "dolly_left": ("Dolly Left", "dolly", "lateral dolly move to the left"),
    "dolly_right": ("Dolly Right", "dolly", "lateral dolly move to the right"),
    "double_dolly": ("Double Dolly", "dolly",
                     "double dolly shot, camera and subject move together"),
    # --- orbit / rotation ---------------------------------------------------
    "orbit_360": ("360 Orbit", "orbit",
                  "full 360-degree orbit around the subject"),
    "arc_left": ("Arc Left", "orbit", "arc move to the left around the subject"),
    "arc_right": ("Arc Right", "orbit", "arc move to the right around the subject"),
    "3d_rotation": ("3D Rotation", "orbit",
                    "smooth 3D rotation around the subject, showing depth"),
    "lazy_susan": ("Lazy Susan", "orbit",
                   "turntable / lazy susan rotation of the subject"),
    # --- crane / jib --------------------------------------------------------
    "crane_up": ("Crane Up", "crane", "crane up rising above the scene"),
    "crane_down": ("Crane Down", "crane", "crane down descending toward the scene"),
    "crane_over_head": ("Crane Over The Head", "crane",
                        "crane move passing over the subject's head"),
    "jib_up": ("Jib Up", "crane", "smooth jib up movement"),
    "jib_down": ("Jib Down", "crane", "smooth jib down movement"),
    # --- pan / tilt ---------------------------------------------------------
    "pan_left": ("Pan Left", "pan", "slow pan to the left"),
    "pan_right": ("Pan Right", "pan", "slow pan to the right"),
    "whip_pan": ("Whip Pan", "pan", "fast whip pan with motion blur"),
    "tilt_up": ("Tilt Up", "pan", "slow tilt upward"),
    "tilt_down": ("Tilt Down", "pan", "slow tilt downward"),
    # --- handheld / POV -----------------------------------------------------
    "handheld": ("Handheld", "handheld",
                 "shaky handheld camera, documentary style realism"),
    "snorricam": ("Snorricam", "handheld",
                  "snorricam rig fixed to the subject, background swings around"),
    "wiggle": ("Wiggle", "handheld",
               "subtle wiggle camera, rhythmic handheld motion"),
    "dutch_angle": ("Dutch Angle", "handheld",
                    "dutch angle tilt, canted horizon for tension"),
    "head_tracking": ("Head Tracking", "handheld",
                      "camera tracks the subject's head movement"),
    "hero_cam": ("Hero Cam", "handheld",
                 "low hero camera looking up at the subject, heroic framing"),
    "object_pov": ("Object POV", "handheld",
                   "POV from the object's perspective looking outward"),
    "eyes_in": ("Eyes In", "handheld",
                "extreme close-up pushing into the subject's eyes"),
    "mouth_in": ("Mouth In", "handheld",
                 "close-up move toward the subject's mouth as they speak"),
    "overhead": ("Overhead", "handheld",
                 "top-down overhead shot looking straight down"),
    "incline": ("Incline", "handheld",
                "tilted incline camera roll, diagonal composition"),
    "glam": ("Glam", "handheld",
             "glamorous beauty-cam framing with soft flattering light"),
    "eating_zoom": ("Eating Zoom", "handheld",
                    "playful zoom toward food being eaten"),
    "flying_cam_transition": ("Flying Cam Transition", "handheld",
                              "flying camera swoops through the scene as a transition"),
    "bts": ("BTS", "handheld",
            "behind-the-scenes documentary camera observing the set"),
    "robo_arm": ("Robo Arm", "handheld",
                 "high-speed robotic camera arm sweep around the action"),
    # --- vehicle ------------------------------------------------------------
    "car_chasing": ("Car Chasing", "vehicle",
                    "dynamic car chase camera, fast tracking alongside the vehicle"),
    "car_grip": ("Car Grip", "vehicle",
                 "camera mounted on the car body, road rushing past"),
    "buckle_up": ("Buckle Up", "vehicle",
                  "in-car camera from the dashboard, interior perspective"),
    "road_rush": ("Road Rush", "vehicle",
                  "extreme low road-level rush forward at high speed"),
    # --- time / shutter -----------------------------------------------------
    "hyperlapse": ("Hyperlapse", "time",
                   "hyperlapse motion, time compressed while moving through space"),
    "timelapse_human": ("Timelapse Human", "time",
                        "timelapse with a person moving fast through the frame"),
    "timelapse_landscape": ("Timelapse Landscape", "time",
                            "scenic landscape timelapse, clouds and light racing"),
    "low_shutter": ("Low Shutter", "time",
                    "slow shutter speed, trailing light streaks and motion blur"),
    "static": ("Static", "time", "locked-off static tripod shot, no movement"),
    # --- special ------------------------------------------------------------
    "bullet_time": ("Bullet Time", "special",
                    "bullet time freeze, time slows while the camera orbits"),
    "fpv_drone": ("FPV Drone", "special",
                  "FPV drone flight, agile acrobatic aerial dive"),
    "fisheye": ("Fisheye", "special",
                "fisheye lens distortion, ultra-wide curved perspective"),
    "focus_change": ("Focus Change", "special",
                     "rack focus shift between foreground and background"),
    "through_object_in": ("Through Object In", "special",
                          "camera pushes through an object into the next scene"),
    "through_object_out": ("Through Object Out", "special",
                           "camera pulls out through an object revealing the scene"),
    "aerial_pullback": ("Aerial Pullback", "special",
                        "high aerial pullback revealing the vast environment"),
    "flying_cam": ("Flying Cam", "special",
                   "smooth flying camera glide over the scene"),
    "general": ("General", "special", "natural cinematic camera movement"),
}

_NONE_VALUES = {"", "-", "—", "none", "off", "kein preset", "kein", "keine"}


def resolve_camera(value: str | None) -> str | None:
    """Slug for a slug/label (None = unset, '' = unknown value)."""
    text = str(value or "").strip()
    if text.lower() in _NONE_VALUES:
        return None
    low = text.lower()
    if low in CAMERA_PRESETS:
        return low
    for slug, (label, _group, _prompt) in CAMERA_PRESETS.items():
        if label.lower() == low:
            return slug
    return ""


def camera_prompt(value: str | None) -> str | None:
    slug = resolve_camera(value)
    if not slug:
        return None
    return CAMERA_PRESETS[slug][2]


def camera_label(slug: str) -> str:
    entry = CAMERA_PRESETS.get(slug)
    return entry[0] if entry else slug


def camera_labels() -> list[str]:
    return [entry[0] for entry in CAMERA_PRESETS.values()]


def list_cameras() -> list[dict[str, str]]:
    return [{"slug": slug, "label": label, "group": group}
            for slug, (label, group, _prompt) in CAMERA_PRESETS.items()]

