"""Pre-configured AI media provider presets + lazy model cache.

Ships with 5 ready-to-use providers (OpenRouter, fal.ai, Replicate, OpenAI,
Stability AI). Operators can add custom providers (OpenAI-compatible endpoints,
local ComfyUI/Ollama/vLLM) via the Configuration Settings Popup.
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
    category: str = "cloud"  # "cloud" | "custom"


@dataclass
class ModelCache:
    """10-minute TTL cache for provider model lists."""

    models: list[str] = field(default_factory=list)
    fetched_at: float = 0.0
    ttl: float = 600.0

    def is_valid(self) -> bool:
        return self.models and (time.time() - self.fetched_at) < self.ttl


BUILTIN_PROVIDERS: dict[str, ProviderDef] = {
    "openrouter": ProviderDef(
        "openrouter",
        "OpenRouter",
        "https://openrouter.ai/api/v1",
        ["stabilityai/stable-diffusion-3.5-large", "openai/dall-e-3",
         "google/gemini-2.5-flash-image"],
        "stabilityai/stable-diffusion-3.5-large",
        "Authorization",
        "Bearer {}",
        "cloud",
    ),
    "fal_ai": ProviderDef(
        "fal_ai",
        "fal.ai",
        "https://fal.run",
        ["fal-ai/flux/dev", "fal-ai/flux-pro", "fal-ai/stable-diffusion-v3"],
        "fal-ai/flux/dev",
        "Authorization",
        "Key {}",
        "cloud",
    ),
    "replicate": ProviderDef(
        "replicate",
        "Replicate",
        "https://api.replicate.com/v1",
        ["stability-ai/sdxl", "black-forest-labs/flux-schnell",
         "lucataco/sdxl-lightning"],
        "stability-ai/sdxl",
        "Authorization",
        "Token {}",
        "cloud",
    ),
    "openai": ProviderDef(
        "openai",
        "OpenAI",
        "https://api.openai.com/v1",
        ["dall-e-3", "dall-e-2", "gpt-4o-mini"],
        "dall-e-3",
        "Authorization",
        "Bearer {}",
        "cloud",
    ),
    "stability": ProviderDef(
        "stability",
        "Stability AI",
        "https://api.stability.ai/v1",
        ["sd3", "sd3-turbo", "stable-diffusion-xl-1024-v1-0"],
        "sd3",
        "Authorization",
        "Bearer {}",
        "cloud",
    ),
}

_MODEL_CACHE: dict[str, ModelCache] = {}


def get_provider_def(provider_id: str) -> ProviderDef | None:
    """Resolve a built-in or custom provider definition by id."""
    key = (provider_id or "").strip().lower()
    if key in BUILTIN_PROVIDERS:
        return BUILTIN_PROVIDERS[key]
    from .secrets import get_custom_providers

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
        )
    return None


def list_available_providers() -> list[str]:
    """Return all provider ids (built-in first, then custom)."""
    from .secrets import get_custom_providers

    return list(BUILTIN_PROVIDERS.keys()) + list(get_custom_providers().keys())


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
    from .secrets import is_configured

    out: list[dict[str, Any]] = []
    for pid in list_available_providers():
        pdef = get_provider_def(pid)
        if not pdef:
            continue
        out.append(
            {
                "id": pid,
                "label": pdef.label,
                "endpoint": pdef.endpoint,
                "default_model": pdef.default_model,
                "category": pdef.category,
                "configured": is_configured(pid),
            }
        )
    return out
