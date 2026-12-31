"""Pre-configured AI media provider presets + lazy model cache.

Ships with cloud providers (OpenRouter, fal.ai, Replicate, OpenAI,
Stability AI, Anthropic, ElevenLabs) and a local ComfyUI endpoint.
Operators add/edit/enable providers via File -> Config in the GUI (or the
``providers`` CLI command). Non-secret definitions live in config_store.
"""

from __future__ import annotations

import time
from dataclasses import dataclass, field
from typing import Any


@dataclass
class ProviderDef:
    """Definition of an AI media provider."""

    id: str
    label: str
    endpoint: str
    models: list[str]
    default_model: str
    auth_header_key: str = "Authorization"
    auth_header_format: str = "Bearer {}"
    category: str = "cloud"  # "cloud" | "local" | "custom"
    requires_key: bool = True


@dataclass
class ModelCache:
    """10-minute TTL cache for provider model lists."""

    models: list[str] = field(default_factory=list)
    fetched_at: float = 0.0
    ttl: float = 600.0

    def is_valid(self) -> bool:
        return bool(self.models) and (time.time() - self.fetched_at) < self.ttl


BUILTIN_PROVIDERS: dict[str, ProviderDef] = {
    "openrouter": ProviderDef(
        "openrouter", "OpenRouter", "https://openrouter.ai/api/v1",
        ["stabilityai/stable-diffusion-3.5-large", "openai/dall-e-3",
         "google/gemini-2.5-flash-image"],
        "stabilityai/stable-diffusion-3.5-large",
    ),
    "fal_ai": ProviderDef(
        "fal_ai", "fal.ai", "https://fal.run",
        ["fal-ai/flux/dev", "fal-ai/flux-pro", "fal-ai/stable-diffusion-v3"],
        "fal-ai/flux/dev", "Authorization", "Key {}",
    ),
    "replicate": ProviderDef(
        "replicate", "Replicate", "https://api.replicate.com/v1",
        ["stability-ai/sdxl", "black-forest-labs/flux-schnell",
         "lucataco/sdxl-lightning"],
        "stability-ai/sdxl", "Authorization", "Token {}",
    ),
    "openai": ProviderDef(
        "openai", "OpenAI", "https://api.openai.com/v1",
        ["dall-e-3", "dall-e-2", "gpt-4o-mini"],
        "dall-e-3",
    ),
    "stability": ProviderDef(
        "stability", "Stability AI", "https://api.stability.ai/v1",
        ["sd3", "sd3-turbo", "stable-diffusion-xl-1024-v1-0"],
        "sd3",
    ),
    "anthropic": ProviderDef(
        "anthropic", "Anthropic", "https://api.anthropic.com/v1",
        ["claude-sonnet-4-5", "claude-opus-4-1"],
        "claude-sonnet-4-5", "x-api-key", "{}",
    ),
    "elevenlabs": ProviderDef(
        "elevenlabs", "ElevenLabs", "https://api.elevenlabs.io/v1",
        ["eleven_multilingual_v2", "eleven_turbo_v2_5", "eleven_text_to_sound_v2"],
        "eleven_multilingual_v2", "xi-api-key", "{}",
    ),
    "comfyui": ProviderDef(
        "comfyui", "ComfyUI (local)", "http://127.0.0.1:8188",
        ["local-sdxl", "local-flux", "local-wan-video"],
        "local-sdxl", "Authorization", "Bearer {}", "local", False,
    ),
}

_MODEL_CACHE: dict[str, ModelCache] = {}


def get_provider_def(provider_id: str) -> ProviderDef | None:
    """Resolve a built-in or custom provider definition by id."""
    key = (provider_id or "").strip().lower()
    if key in BUILTIN_PROVIDERS:
        return BUILTIN_PROVIDERS[key]
    from .config_store import get_custom_providers

    custom = get_custom_providers()
    if provider_id in custom:
        c = custom[provider_id]
        return ProviderDef(
            id=provider_id,
            label=c.get("label", provider_id),
            endpoint=c.get("endpoint", ""),
            models=list(c.get("models", [])),
            default_model=c.get("default_model", ""),
            auth_header_key=c.get("auth_header_key", "Authorization"),
            auth_header_format=c.get("auth_header_format", "Bearer {}"),
            category="custom",
            requires_key=bool(c.get("requires_key", True)),
        )
    return None


def list_available_providers() -> list[str]:
    """Return all provider ids (built-in first, then custom)."""
    from .config_store import get_custom_providers

    return list(BUILTIN_PROVIDERS.keys()) + list(get_custom_providers().keys())


def list_enabled_providers() -> list[str]:
    """Provider ids the operator has not disabled (for generation selectors)."""
    from .config_store import is_provider_enabled

    return [p for p in list_available_providers() if is_provider_enabled(p)]


def get_models(provider_id: str) -> list[str]:
    """Return a provider's model list, using the cached value when fresh."""
    cache = _MODEL_CACHE.get(provider_id)
    if cache and cache.is_valid():
        return cache.models
    pdef = get_provider_def(provider_id)
    if not pdef:
        return []
    return list(pdef.models)


def refresh_models(provider_id: str, models: list[str]) -> None:
    """Manually update the cached model list for a provider."""
    _MODEL_CACHE[provider_id] = ModelCache(models=list(models), fetched_at=time.time())


def auth_headers(provider_id: str, api_key: str) -> dict[str, str]:
    """Build the provider-specific auth header dict from a raw API key."""
    pdef = get_provider_def(provider_id)
    if not pdef:
        return {}
    return {pdef.auth_header_key: pdef.auth_header_format.format(api_key)}


def provider_summary() -> list[dict[str, Any]]:
    """Return non-secret provider metadata for the status dashboard."""
    from .config_store import is_provider_enabled
    from .secrets import key_status

    out: list[dict[str, Any]] = []
    for pid in list_available_providers():
        pdef = get_provider_def(pid)
        if not pdef:
            continue
        status = key_status(pid, requires_key=pdef.requires_key)
        out.append(
            {
                "id": pid,
                "label": pdef.label,
                "endpoint": pdef.endpoint,
                "default_model": pdef.default_model,
                "category": pdef.category,
                "requires_key": pdef.requires_key,
                "enabled": is_provider_enabled(pid),
                "configured": status in (
                    "Configured in Keyring", "Configured via Environment",
                    "Configured in local file (fallback)", "Not required"),
                "key_status": status,
            }
        )
    return out
