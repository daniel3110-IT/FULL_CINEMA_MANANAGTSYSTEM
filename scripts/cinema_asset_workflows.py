"""ComfyUI txt2img API workflows for the CINEHAUS asset pipeline (Rev. 99).

Two graph shapes, chosen by the manifest entry:
  - checkpoint models (SD / SDXL): `model` key -> CheckpointLoaderSimple graph
  - Flux models: `unet` key -> UNETLoader + DualCLIPLoader(type=flux) + VAELoader;
    an optional `guidance` key adds the FluxGuidance node (dev-style models).
Flux models are step-distilled: schnell runs with 4-8 steps, cfg 1.0, euler/simple.
"""

from __future__ import annotations

from typing import Any


def build_workflow(asset: dict[str, Any], prompt_style: dict[str, str]) -> dict[str, Any]:
    """Return the ComfyUI API-format graph for one manifest asset."""
    positive = str(asset["positive"]) + prompt_style.get("positive_suffix", "")
    negative = str(asset.get("negative") or prompt_style.get("negative", ""))
    seed = int(asset.get("seed", 1))
    width, height = int(asset["width"]), int(asset["height"])
    prefix = "cinehaus/" + str(asset["id"])
    if asset.get("unet"):
        graph: dict[str, Any] = {
            "1": {"class_type": "UNETLoader", "inputs": {
                "unet_name": asset["unet"], "weight_dtype": asset.get("weight_dtype", "default")}},
            "11": {"class_type": "DualCLIPLoader", "inputs": {
                "clip_name1": asset.get("clip_l", "clip_l.safetensors"),
                "clip_name2": asset.get("t5", "t5xxl_fp8_e4m3fn_scaled.safetensors"),
                "type": "flux"}},
            "10": {"class_type": "VAELoader", "inputs": {
                "vae_name": asset.get("vae", "flux_vae.safetensors")}},
            "5": {"class_type": "EmptyLatentImage", "inputs": {
                "width": width, "height": height, "batch_size": 1}},
            "6": {"class_type": "CLIPTextEncode", "inputs": {"text": positive, "clip": ["11", 0]}},
            "12": {"class_type": "CLIPTextEncode", "inputs": {"text": "", "clip": ["11", 0]}},
        }
        positive_ref: list[Any] = ["6", 0]
        if asset.get("guidance") is not None:
            graph["20"] = {"class_type": "FluxGuidance", "inputs": {
                "conditioning": ["6", 0], "guidance": float(asset["guidance"])}}
            positive_ref = ["20", 0]
        graph["3"] = {"class_type": "KSampler", "inputs": {
            "seed": seed, "steps": int(asset.get("steps", 8)),
            "cfg": float(asset.get("cfg", 1.0)), "sampler_name": asset.get("sampler", "euler"),
            "scheduler": asset.get("scheduler", "simple"), "denoise": 1.0,
            "model": ["1", 0], "positive": positive_ref, "negative": ["12", 0],
            "latent_image": ["5", 0]}}
        graph["8"] = {"class_type": "VAEDecode", "inputs": {"samples": ["3", 0], "vae": ["10", 0]}}
        graph["9"] = {"class_type": "SaveImage", "inputs": {"filename_prefix": prefix, "images": ["8", 0]}}
        return graph
    return {
        "4": {"class_type": "CheckpointLoaderSimple", "inputs": {"ckpt_name": asset["model"]}},
        "5": {"class_type": "EmptyLatentImage", "inputs": {
            "width": width, "height": height, "batch_size": 1}},
        "6": {"class_type": "CLIPTextEncode", "inputs": {"text": positive, "clip": ["4", 1]}},
        "7": {"class_type": "CLIPTextEncode", "inputs": {"text": negative, "clip": ["4", 1]}},
        "3": {"class_type": "KSampler", "inputs": {
            "seed": seed, "steps": int(asset.get("steps", 20)),
            "cfg": float(asset.get("cfg", 5.0)), "sampler_name": asset.get("sampler", "dpmpp_2m"),
            "scheduler": asset.get("scheduler", "karras"), "denoise": 1.0,
            "model": ["4", 0], "positive": ["6", 0], "negative": ["7", 0], "latent_image": ["5", 0]}},
        "8": {"class_type": "VAEDecode", "inputs": {"samples": ["3", 0], "vae": ["4", 2]}},
        "9": {"class_type": "SaveImage", "inputs": {"filename_prefix": prefix, "images": ["8", 0]}},
    }
