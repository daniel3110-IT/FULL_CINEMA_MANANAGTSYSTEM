#!/usr/bin/env python3
"""Build interaction_audit/interaction_plan.json from curated safe-action specs."""
from __future__ import annotations

import json
from pathlib import Path

OUT = Path(__file__).resolve().parent.parent / "interaction_audit"
OUT.mkdir(exist_ok=True)


def click_text(sel: str, text: str) -> str:
    t = json.dumps(text)
    return ("(function(){var els=[...document.querySelectorAll(%s)];"
            "var x=els.find(function(e){return ((e.innerText||'').trim()).indexOf(%s)>=0;});"
            "if(x){x.click();return 'clicked';}return 'not_found';})()" % (json.dumps(sel), t))


def expand_details(idx: int) -> str:
    return ("(function(){var d=document.querySelectorAll('details')[%d];"
            "if(!d)return 'no_details';var s=d.querySelector('summary');"
            "if(s){s.click();return 'toggled:'+d.open;}d.open=true;return 'opened';})()" % idx)


BTN = 'button, a, [role=button]'
TAB = '[role=tab], .ch-tab, .tab, button'

plan = []

# ---------------- 01_public_web / anon ----------------
plan.append({
    "system": "01_public_web", "account": "anon", "route": "program",
    "steps": [
        {"desc": "Click filter chip 'Heute'", "js": click_text(BTN, "Heute")},
        {"desc": "Click filter chip 'Abend'", "js": click_text(BTN, "Abend (17")},
        {"desc": "Click 'Alle ausklappen'", "js": click_text(BTN, "Alle ausklappen")},
        {"desc": "Click 'Filter zurücksetzen'", "js": click_text(BTN, "Filter zurücksetzen")},
    ]})
plan.append({
    "system": "01_public_web", "account": "anon", "route": "home",
    "steps": [
        {"desc": "Expand first film details accordion", "js": expand_details(0)},
    ]})
plan.append({
    "system": "01_public_web", "account": "anon", "route": "faq",
    "steps": [
        {"desc": "Expand first FAQ details", "js": expand_details(0)},
    ]})
plan.append({
    "system": "01_public_web", "account": "anon", "route": "galerie",
    "steps": [
        {"desc": "Visitor map: switch floor 'EG · Hallen 1–6'", "js": click_text(BTN, "EG · Hallen 1")},
        {"desc": "Visitor map: switch floor '1. OG · Hallen 7–12'", "js": click_text(BTN, "1. OG")},
        {"desc": "Visitor map: filter 'Säle'", "js": click_text(BTN, "Säle")},
        {"desc": "Visitor map: zoom in (+)", "js": click_text(BTN, "+")},
        {"desc": "Visitor map: filter 'Alle'", "js": click_text(BTN, "Alle")},
        {"desc": "Visitor map: 'Display-Ansicht'", "js": click_text(BTN, "Display-Ansicht")},
    ]})

# ---------------- 01_public_web / Test (member) ----------------
plan.append({
    "system": "01_public_web", "account": "Test", "route": "account",
    "steps": [
        {"desc": "Account tab: Buchungen & Reservierungen", "js": click_text(TAB, "Buchungen & Reservierungen")},
        {"desc": "Account tab: Gruppenkino", "js": click_text(TAB, "Gruppenkino")},
        {"desc": "Account tab: CINEHAUS-Mitgliederprogramm", "js": click_text(TAB, "CINEHAUS-Mitgliederprogramm")},
        {"desc": "Account tab: Profil", "js": click_text(TAB, "Profil")},
    ]})
plan.append({
    "system": "01_public_web", "account": "Test", "route": "member",
    "steps": [
        {"desc": "Member center: tab 'CinePass'", "js": click_text(BTN, "CinePass")},
        {"desc": "Member center: tab 'watchlist'", "js": click_text(BTN, "watchlist")},
        {"desc": "Member center: tab 'Journal'", "js": click_text(BTN, "Journal")},
        {"desc": "Member center: tab 'Profil'", "js": click_text(BTN, "Profil")},
        {"desc": "Member center: tab 'Belege'", "js": click_text(BTN, "Belege")},
    ]})
plan.append({
    "system": "01_public_web", "account": "Test", "route": "galerie",
    "steps": [
        {"desc": "Visitor map (member): floor '2. OG · Hallen 13–16'", "js": click_text(BTN, "2. OG")},
        {"desc": "Visitor map (member): filter 'Gastro'", "js": click_text(BTN, "Gastro")},
        {"desc": "Visitor map (member): 'Labels' toggle", "js": click_text(BTN, "Labels")},
    ]})

# ---------------- 02_management / super_admin ----------------
plan.append({
    "system": "02_management", "account": "super_admin", "route": "admin_site_map",
    "steps": [
        {"desc": "Employee map: switch floor 'UG -3 · Technik'", "js": click_text(BTN, "UG -3")},
        {"desc": "Employee map: switch floor 'UG -1 · Logistik'", "js": click_text(BTN, "UG -1")},
        {"desc": "Employee map: switch floor '5. OG · Sky Lounge'", "js": click_text(BTN, "5. OG")},
        {"desc": "Employee map: toggle security layer 'Sammelpunkte'", "js": click_text(BTN, "Sammelpunkte")},
        {"desc": "Employee map: toggle security layer 'Fluchtwege'", "js": click_text(BTN, "Fluchtwege")},
    ]})
plan.append({
    "system": "02_management", "account": "super_admin", "route": "admin_shifts",
    "steps": [
        {"desc": "Expand details 'Neue Schicht anlegen'", "js": expand_details(0)},
        {"desc": "Expand details 'Geplante Schichten'", "js": expand_details(1)},
        {"desc": "Expand details 'Abdeckung'", "js": expand_details(2)},
    ]})
plan.append({
    "system": "02_management", "account": "super_admin", "route": "admin_device_registration",
    "steps": [
        {"desc": "Expand details 'Ausstehende Kopplungsanfragen'", "js": expand_details(0)},
        {"desc": "Expand details 'Registrierte Geräte'", "js": expand_details(1)},
    ]})
plan.append({
    "system": "02_management", "account": "super_admin", "route": "admin_employees",
    "steps": [
        {"desc": "Expand details 'Neuen Mitarbeiter anlegen'", "js": expand_details(0)},
        {"desc": "Expand details 'Mitarbeiter-Verzeichnis'", "js": expand_details(1)},
    ]})
plan.append({
    "system": "02_management", "account": "super_admin", "route": "admin_maintenance",
    "steps": [
        {"desc": "Expand first details block", "js": expand_details(0)},
    ]})

# ---------------- 03_pos_kiosk / super_admin ----------------
plan.append({
    "system": "03_pos_kiosk", "account": "super_admin", "route": "admin_pos",
    "steps": [
        {"desc": "POS: expand details 'Filme & Vorstellungen'", "js": expand_details(0)},
        {"desc": "POS: click 'Belege & Transaktionen'", "js": click_text(BTN, "Belege & Transaktionen")},
        {"desc": "POS: click 'Ticketschalter'", "js": click_text(BTN, "Ticketschalter")},
        {"desc": "POS: click 'Gastronomie-Katalog'", "js": click_text(BTN, "Gastronomie-Katalog")},
        {"desc": "POS: click 'Restaurant'", "js": click_text(BTN, "Restaurant")},
        {"desc": "POS: click 'Bar'", "js": click_text(BTN, "Bar")},
        {"desc": "POS: click 'Shop & Event-Kasse'", "js": click_text(BTN, "Shop & Event-Kasse")},
        {"desc": "POS: expand details 'Tischplan'", "js": expand_details(3)},
        {"desc": "POS: click 'Alle aufklappen'", "js": click_text(BTN, "Alle aufklappen")},
    ]})

# ---------------- 04_cinemacontrol_web / super_admin ----------------
plan.append({
    "system": "04_cinemacontrol_web", "account": "super_admin", "route": "cinema_control",
    "steps": [
        {"desc": "CinemaControl: module chip 'Rot'", "js": click_text(BTN, "Rot")},
        {"desc": "CinemaControl: tab 'Cue-Timeline'", "js": click_text(BTN, "Cue-Timeline")},
        {"desc": "CinemaControl: tab 'DCP & KDM'", "js": click_text(BTN, "DCP & KDM")},
        {"desc": "CinemaControl: tab 'Simulation & Dev-Lab'", "js": click_text(BTN, "Simulation & Dev-Lab")},
        {"desc": "CinemaControl: module chip 'Alle'", "js": click_text(BTN, "Alle")},
    ]})

(OUT / "interaction_plan.json").write_text(json.dumps(plan, indent=1), encoding="utf-8")
print("PLAN WRITTEN:", len(plan), "page groups;",
      sum(len(p["steps"]) for p in plan), "steps")
