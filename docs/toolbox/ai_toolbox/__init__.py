"""CINEHAUS AI Media Generation Toolbox.

Universal, standalone Python CLI & package for AI-generated media assets
(images, video, audio) with cinema-ready presets, secure manual API-key
configuration and optional import into the cinema media pool.

Dev/Test only. Requires Python >= 3.10.
No API keys are harvested automatically — the operator enters them manually
through the Configuration Settings Popup (`python -m ... config-ui`).
"""

__version__ = "1.0.0"
__all__ = [
    "cli",
    "config_ui",
    "config_manager",
    "config_store",
    "providers",
    "generator",
    "agent",
    "presets",
    "preset_loader",
    "requirements_loader",
    "media_types",
    "cinema_import",
    "status",
    "secrets",
    "budget",
    "image_opt",
    "gui_app",
    "validation",
    "reference_manager",
    "multi_model_config",
    "batch_config",
    "parallel_engine",
    "config_paths",
    "model_catalog",
    "agent_bridge",
]
