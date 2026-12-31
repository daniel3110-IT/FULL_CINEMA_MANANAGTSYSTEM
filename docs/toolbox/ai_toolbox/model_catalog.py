"""Model catalog with capabilities (Rev. 116b).

Each model declares what it can do (capabilities). The GUI shows these as
checkboxes in the Generation panel (ModelCapabilitiesPanel) and inside the
10-row Model Slot Matrix — no hidden dialog. CLI: `models` subcommand.

Capability IDs:
  image_generation, image_edit, image_reference,
  video_generation, video_reference,
  voice_generation, voice_reference,
  sound_generation, sound_reference,
  music_generation, music_reference, text.
"""

from __future__ import annotations

from typing import Any

_CAPS: dict[str, str] = {
    "image_generation": "Bild-Gen",
    "image_edit": "Bild-Bearb.",
    "image_reference": "Ref. Bild",
    "video_generation": "Video-Gen",
    "video_reference": "Ref. Video",
    "voice_generation": "Stimme-Gen",
    "voice_reference": "Ref. Stimme",
    "sound_generation": "Sound-Gen",
    "sound_reference": "Ref. Sound",
    "music_generation": "Musik-Gen",
    "music_reference": "Ref. Musik",
    "text": "Text",
}

ALL_CAPS: list[str] = list(_CAPS.keys())

# Media type -> capabilities relevant for the catalog filter.
MEDIA_CAPS: dict[str, tuple[str, ...]] = {
    "image": ("image_generation", "image_edit"),
    "video": ("video_generation",),
    "audio": ("voice_generation",),
    "sound": ("sound_generation",),
    "music": ("music_generation",),
}


def cap_label(cap_id: str) -> str:
    """German checkbox label for a capability id."""
    return _CAPS.get(cap_id, cap_id)


# Built-in model definitions: (id, label, provider, capabilities)
_IMAGE: tuple[tuple[str, str, str, tuple[str, ...]], ...] = (
    ("fal-ai/flux/dev", "FLUX.1 dev", "fal_ai",
     ("image_generation", "image_reference")),
    ("fal-ai/flux/schnell", "FLUX.1 schnell", "fal_ai",
     ("image_generation", "image_reference")),
    ("fal-ai/flux-pro/v1.1", "FLUX 1.1 Pro", "fal_ai",
     ("image_generation", "image_reference", "image_edit")),
    ("fal-ai/flux-pro/v1.1-ultra", "FLUX 1.1 Pro Ultra", "fal_ai",
     ("image_generation", "image_reference", "image_edit")),
    ("fal-ai/bytedance/seedream/v4", "Seedream 4.0", "fal_ai",
     ("image_generation", "image_reference", "image_edit")),
    ("fal-ai/bytedance/seedream/v3", "Seedream 3.0", "fal_ai",
     ("image_generation", "image_reference")),
    ("fal-ai/qwen-image", "Qwen Image", "fal_ai",
     ("image_generation", "image_reference", "image_edit")),
    ("fal-ai/qwen-image-edit", "Qwen Image Edit", "fal_ai",
     ("image_edit", "image_reference")),
    ("fal-ai/z-image/turbo", "Z-Image Turbo", "fal_ai",
     ("image_generation", "image_reference")),
    ("fal-ai/nano-banana", "Nano Banana (Gemini 2.5)", "fal_ai",
     ("image_generation", "image_reference", "text")),
    ("fal-ai/recraft/v3", "Recraft V3", "fal_ai",
     ("image_generation", "image_reference", "image_edit")),
    ("fal-ai/ideogram/v3", "Ideogram V3", "fal_ai",
     ("image_generation", "image_reference")),
    ("fal-ai/stable-diffusion-v3", "Stable Diffusion 3", "fal_ai",
     ("image_generation", "image_reference", "image_edit")),
    ("stabilityai/stable-diffusion-3.5-large", "SD 3.5 Large", "openrouter",
     ("image_generation", "image_reference")),
    ("google/gemini-2.5-flash-image", "Gemini 2.5 Flash Image", "openrouter",
     ("image_generation", "image_reference", "text")),
    ("dall-e-3", "DALL\u00b7E 3", "openai", ("image_generation",)),
    ("dall-e-2", "DALL\u00b7E 2", "openai", ("image_generation",)),
    ("gpt-image-1", "GPT-Image 1", "openai", ("image_generation",)),
    ("black-forest-labs/flux.2-pro", "FLUX.2 Pro", "openrouter",
     ("image_generation", "image_reference", "image_edit")),
    ("bytedance-seed/seedream-5-5", "Seedream 5.5", "openrouter",
     ("image_generation", "image_reference", "image_edit")),
    ("qwen/qwen-image-3-pro", "Qwen Image 3 Pro", "openrouter",
     ("image_generation", "image_reference", "image_edit")),
    ("sd3", "SD 3", "stability", ("image_generation",)),
    ("sd3-turbo", "SD 3 Turbo", "stability", ("image_generation",)),
    ("stable-diffusion-xl-1024-v1-0", "SDXL 1.0", "stability",
     ("image_generation", "image_reference", "image_edit")),
    ("stability-ai/sdxl", "SDXL (Replicate)", "replicate",
     ("image_generation", "image_reference", "image_edit")),
    ("black-forest-labs/flux-schnell", "FLUX schnell (Replicate)", "replicate",
     ("image_generation", "image_reference")),
    ("lucataco/sdxl-lightning", "SDXL Lightning", "replicate",
     ("image_generation",)),
    ("local-sdxl", "SDXL (local ComfyUI)", "comfyui",
     ("image_generation", "image_reference", "image_edit")),
    ("local-flux", "FLUX (local ComfyUI)", "comfyui",
     ("image_generation", "image_reference", "image_edit")),
)

_VIDEO: tuple[tuple[str, str, str, tuple[str, ...]], ...] = (
    ("fal-ai/wan/v2.2", "Wan 2.2", "fal_ai",
     ("video_generation", "image_reference")),
    ("fal-ai/kling-video/v2/master", "Kling 2.0 Master", "fal_ai",
     ("video_generation", "image_reference", "video_reference")),
    ("fal-ai/minimax/hailuo-02", "Hailuo 02 (MiniMax)", "fal_ai",
     ("video_generation", "image_reference")),
    ("fal-ai/seedance/v1", "Seedance 1.0", "fal_ai",
     ("video_generation", "image_reference")),
    ("fal-ai/veo3", "Veo 3 (Google)", "fal_ai",
     ("video_generation", "image_reference")),
    ("fal-ai/ltx-video", "LTX Video", "fal_ai", ("video_generation",)),
    ("minimax/video-01", "MiniMax Video-01", "replicate",
     ("video_generation",)),
    ("local-wan-video", "Wan Video (local ComfyUI)", "comfyui",
     ("video_generation", "video_reference")),
)

_AUDIO: tuple[tuple[str, str, str, tuple[str, ...]], ...] = (
    ("eleven_multilingual_v2", "ElevenLabs Multilingual v2", "elevenlabs",
     ("voice_generation", "voice_reference")),
    ("eleven_turbo_v2_5", "ElevenLabs Turbo v2.5", "elevenlabs",
     ("voice_generation", "voice_reference")),
    ("eleven_multilingual_sts_v2", "ElevenLabs Speech-to-Speech v2",
     "elevenlabs", ("voice_generation", "voice_reference")),
    ("eleven_text_to_sound_v2", "ElevenLabs Text-to-Sound v2", "elevenlabs",
     ("sound_generation",)),
    ("fal-ai/stable-audio-open", "Stable Audio Open (fal.ai)", "fal_ai",
     ("sound_generation", "sound_reference",
      "music_generation", "music_reference")),
    ("stable-audio-2", "Stable Audio 2", "stability",
     ("music_generation", "music_reference",
      "sound_generation", "sound_reference")),
    ("stability-ai/stable-audio-open-1.0", "Stable Audio Open 1.0",
     "replicate", ("music_generation",)),
)

_TEXT: tuple[tuple[str, str, str, tuple[str, ...]], ...] = (
    ("claude-sonnet-4-5", "Claude Sonnet 4.5", "anthropic", ("text",)),
    ("claude-opus-4-1", "Claude Opus 4.1", "anthropic", ("text",)),
    ("google/gemini-2.5-flash", "Gemini 2.5 Flash", "openrouter",
     ("text", "image_reference")),
)

_BUILTIN = _IMAGE + _VIDEO + _AUDIO + _TEXT


def all_models() -> list[dict[str, Any]]:
    """Full catalog: built-in + user-defined models from config_store."""
    from .custom_models_store import get_custom_models
    builtin = [{"id": r[0], "label": r[1], "provider": r[2],
                "capabilities": list(r[3])} for r in _BUILTIN]
    custom = get_custom_models()
    return builtin + (custom or [])


def search_models(query: str = "", cap: str | None = None,
                  provider: str | None = None,
                  media_type: str | None = None) -> list[dict[str, Any]]:
    """Search by free text, capability, provider or media type."""
    text = str(query or "").strip().lower()
    cp = str(cap or "").strip().lower()
    pv = str(provider or "").strip().lower()
    mt = str(media_type or "").strip().lower()
    wanted = MEDIA_CAPS.get(mt, ()) if mt else ()
    hits: list[dict[str, Any]] = []
    for e in all_models():
        if cp and cp not in e["capabilities"]:
            continue
        if wanted and not any(c in e["capabilities"] for c in wanted):
            continue
        if pv and e["provider"].lower() != pv:
            continue
        if text:
            haystack = " ".join((e["id"], e["label"], e["provider"])).lower()
            if text not in haystack:
                continue
        hits.append(e)
    return hits


def model_ids(cap: str | None = None) -> list[str]:
    """Model ids (optionally filtered by capability)."""
    return [m["id"] for m in search_models(cap=cap)]


def capabilities_for(model_id: str) -> list[str]:
    """Return the capabilities declared for a model id."""
    for e in all_models():
        if e["id"] == model_id:
            return list(e["capabilities"])
    return []


def suggest_provider(model_id: str) -> str:
    """Suggest the provider id for a model id (catalog or custom_models)."""
    for e in all_models():
        if e["id"] == model_id:
            return e["provider"]
    return ""


def counts_by_cap() -> dict[str, int]:
    """Number of models offering each capability."""
    c: dict[str, int] = {}
    for cap in ALL_CAPS:
        c[cap] = sum(1 for e in all_models() if cap in e["capabilities"])
    return c


def providers_with_cap(cap: str) -> list[str]:
    """Providers that offer at least one model with this capability."""
    return sorted({e["provider"] for e in all_models()
                   if cap in e["capabilities"]})
