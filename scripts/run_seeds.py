#!/usr/bin/env python3
"""CINEHAUS Cinema Management — German (de_DE) test environment seeder.

Generates authentic German business data and documents, then seeds
Dolibarr, Invoice Ninja and Nextcloud. Dev/Test only.
"""
from __future__ import annotations

import argparse
import pathlib
import sys

PROJECT_ROOT = pathlib.Path(__file__).resolve().parent.parent
if str(PROJECT_ROOT) not in sys.path:
    sys.path.insert(0, str(PROJECT_ROOT))

from generators import CinemaFaker, SeedManifest, config
from generators.documents import (
    DOCXGenerator,
    EMLGenerator,
    PDFGenerator,
    PPTXGenerator,
    XLSXGenerator,
)
from seeds.dolibarr import (
    DolibarrClient,
    configure_dolibarr,
    seed_partners,
    seed_products,
    seed_projects,
)
from seeds.invoice_ninja import (
    InvoiceNinjaClient,
    seed_clients,
    seed_invoices,
    seed_payments,
)
from seeds.nextcloud import NextcloudClient, provision_groups, upload_documents


def check_config() -> list[str]:
    """Returns the list of missing required environment variables."""
    missing: list[str] = []
    if not config.DOLIBARR_API_KEY:
        missing.append("DOLIBARR_API_KEY")
    if not config.INVOICENINJA_TOKEN:
        missing.append("INVOICENINJA_TOKEN")
    if not config.NEXTCLOUD_PASSWORD:
        missing.append("NEXTCLOUD_PASSWORD")
    return missing


def contact_for(contacts: list, company_id: int | None):
    """First contact belonging to a company (fallback: first contact)."""
    return next((c for c in contacts if c.company_id == company_id), contacts[0])


def generate_documents(assets_dir: pathlib.Path, faker: CinemaFaker) -> list:
    """Creates all 5 document formats from the generated entities."""
    assets_dir.mkdir(parents=True, exist_ok=True)
    pdf = PDFGenerator(assets_dir)
    docx = DOCXGenerator(assets_dir)
    xlsx = XLSXGenerator(assets_dir)
    pptx = PPTXGenerator(assets_dir)
    eml = EMLGenerator(assets_dir)
    paths: list = []

    companies, contacts = faker.companies, faker.contacts
    b2c, events, invoices = faker.b2c_customers, faker.events, faker.invoices

    # PDF — quotes, booking confirmations, event overview
    company_invoices = [i for i in invoices if i.client_kind == "company"][:3]
    for inv in company_invoices:
        company = next(c for c in companies if c.id == inv.client_id)
        paths.append(pdf.generate_angebot(inv, contact_for(contacts, company.id), company))
    for idx in range(2):
        paths.append(pdf.generate_buchungsbestaetigung(events[idx], b2c[idx % len(b2c)]))
    paths.append(pdf.generate_veranstaltungsuebersicht(events))

    # DOCX — concepts, supplier contracts, meeting minutes
    for ev in events[:2]:
        paths.append(docx.generate_veranstaltungskonzept(
            ev, contact_for(contacts, ev.catering_partner_id)))
    for company in companies[:2]:
        paths.append(docx.generate_lieferantenvertrag(
            company, contact_for(contacts, company.id)))
    for ev in events[:2]:
        paths.append(docx.generate_besprechungsprotokoll(ev, contacts))

    # XLSX — budget calculations and timesheets (with SUM formulas)
    for ev in events[:3]:
        paths.append(xlsx.generate_veranstaltungskalkulation(ev))
    for ev in events[:2]:
        paths.append(xlsx.generate_stundennachweis(ev, contacts))

    # PPTX — 4-slide kickoff decks
    for ev in events[:2]:
        paths.append(pptx.generate_projekt_kickoff(ev, companies[0]))

    # EML — customer inquiries and supplier coordination threads
    for idx in range(2):
        paths.append(eml.generate_kundenanfrage(b2c[idx], events[idx]))
    for idx in range(2):
        paths.append(eml.generate_lieferantenkoordination(
            companies[idx], contact_for(contacts, companies[idx].id), events[idx]))
    return paths


def run_dry_run() -> int:
    print("=" * 60)
    print("CINEHAUS Test Environment Seeder — DRY RUN (no changes)")
    print("=" * 60)
    missing = check_config()
    if missing:
        print(f"WARN: missing configuration: {', '.join(missing)}")

    print("\nPlanned entities:")
    print(f"  B2B partners:   {config.COUNT_B2B_PARTNERS}")
    print(f"  B2C customers:  {config.COUNT_B2C_CUSTOMERS}")
    print(f"  Events:         {config.COUNT_EVENTS}")
    print(f"  Invoices:       {config.COUNT_INVOICES}")
    print(f"  Payments:       ~{int(config.COUNT_INVOICES * 0.8)} (~80% of invoices)")

    print("\nPlanned documents: PDF, DOCX, XLSX, PPTX, EML (~23 files)")
    print(f"Output directory: {config.ASSETS_DIR}")

    print("\nService actions (full run only):")
    print(f"  Dolibarr:      {config.DOLIBARR_URL} — config, partners, projects, invoices")
    print(f"  Invoice Ninja: {config.INVOICENINJA_URL} — clients, invoices, payments")
    print(f"  Nextcloud:     {config.NEXTCLOUD_URL} — 5 groups, folder tree, uploads")

    print("\nDry run complete. Nothing was changed.")
    return 0


def _seed_dolibarr(companies, contacts, events, invoices) -> dict:
    print("\n[3/5] Seeding Dolibarr...")
    client = DolibarrClient(config.DOLIBARR_URL, config.DOLIBARR_API_KEY)
    cfg = configure_dolibarr(client)
    print(f"  configured={cfg['configured']} soft_failures={cfg['soft_failures']}")
    partners = seed_partners(client, companies, contacts)
    tp_ok = sum(1 for t in partners["thirdparties"] if t["ok"])
    ct_ok = sum(1 for c in partners["contacts"] if c["ok"])
    print(f"  thirdparties={tp_ok}/{len(partners['thirdparties'])} "
          f"contacts={ct_ok}/{len(partners['contacts'])}")
    products = seed_products(client)
    pr_ok = sum(1 for p in products["products"] if p["ok"])
    lk_ok = sum(1 for lk in products["links"] if lk["ok"])
    print(f"  products={pr_ok}/{len(products['products'])} "
          f"category_links={lk_ok}/{len(products['links'])}")
    projects = seed_projects(client, events, invoices, partners["id_map"])
    prj_ok = sum(1 for p in projects["projects"] if p["ok"])
    inv_ok = sum(1 for i in projects["invoices"] if i["ok"])
    print(f"  projects={prj_ok}/{len(projects['projects'])} "
          f"invoices={inv_ok}/{len(projects['invoices'])}")
    return {"config": cfg, "partners": partners, "products": products,
            "projects": projects}


def _seed_invoice_ninja(companies, b2c, invoices, payments) -> dict:
    print("\n[4/5] Seeding Invoice Ninja...")
    client = InvoiceNinjaClient(config.INVOICENINJA_URL, config.INVOICENINJA_TOKEN)
    nclients = seed_clients(client, companies, b2c)
    cl_ok = sum(1 for c in nclients["clients"] if c["ok"])
    print(f"  clients={cl_ok}/{len(nclients['clients'])}")
    ninvoices = seed_invoices(client, invoices, nclients["id_map"])
    iv_ok = sum(1 for i in ninvoices["invoices"] if i["ok"])
    print(f"  invoices={iv_ok}/{len(ninvoices['invoices'])}")
    npayments = seed_payments(client, invoices, ninvoices["id_map"], payments,
                               nclients["id_map"])
    print(f"  payments={npayments['paid_count']}/{npayments['total_invoices']}")
    return {"clients": nclients, "invoices": ninvoices, "payments": npayments}


def _seed_nextcloud(assets_dir: pathlib.Path) -> dict:
    print("\n[5/5] Provisioning Nextcloud...")
    client = NextcloudClient(
        config.NEXTCLOUD_URL, config.NEXTCLOUD_USER, config.NEXTCLOUD_PASSWORD)
    groups = provision_groups(client, config.NEXTCLOUD_USER)
    gr_ok = sum(1 for g in groups["groups"] if g["ok"])
    print(f"  groups={gr_ok}/{len(groups['groups'])}")
    uploads = upload_documents(client, assets_dir)
    up_ok = sum(1 for u in uploads["uploads"] if u["ok"])
    fo_ok = sum(1 for f in uploads["folders"] if f["ok"])
    print(f"  folders={fo_ok}/{len(uploads['folders'])} "
          f"uploads={up_ok}/{len(uploads['uploads'])}")
    return {"groups": groups, "uploads": uploads}


def run_full() -> int:
    print("=" * 60)
    print("CINEHAUS Test Environment Seeder — FULL RUN")
    print("=" * 60)

    missing = check_config()
    if missing:
        print(f"ERROR: missing configuration: {', '.join(missing)}",
              file=sys.stderr)
        return 2

    print("\n[1/5] Generating German business data...")
    faker = CinemaFaker()
    companies = faker.generate_b2b_partners(config.COUNT_B2B_PARTNERS)
    contacts = faker.generate_contacts()
    b2c = faker.generate_b2c_customers(config.COUNT_B2C_CUSTOMERS)
    events = faker.generate_events(config.COUNT_EVENTS, companies)
    invoices = faker.generate_invoices(config.COUNT_INVOICES, companies, b2c, events)
    payments = faker.generate_payments(invoices)
    print(f"  companies={len(companies)} contacts={len(contacts)} "
          f"b2c={len(b2c)} events={len(events)} "
          f"invoices={len(invoices)} payments={len(payments)}")

    print("\n[2/5] Generating business documents...")
    docs = generate_documents(config.ASSETS_DIR, faker)
    print(f"  documents={len(docs)} -> {config.ASSETS_DIR}")

    dolibarr = _seed_dolibarr(companies, contacts, events, invoices)
    ninja = _seed_invoice_ninja(companies, b2c, invoices, payments)
    cloud = _seed_nextcloud(config.ASSETS_DIR)

    manifest = SeedManifest(
        cinema_name=config.CINEMA_NAME,
        total_companies=len(companies),
        total_contacts=len(contacts),
        total_b2c_customers=len(b2c),
        total_events=len(events),
        total_invoices=len(invoices),
        total_payments=len(payments),
        total_documents=len(docs),
        cross_references={
            "dolibarr": {
                "config": dolibarr["config"],
                "thirdparties": dolibarr["partners"]["thirdparties"],
                "contacts": dolibarr["partners"]["contacts"],
                "products": dolibarr["products"]["products"],
                "projects": dolibarr["projects"]["projects"],
                "invoices": dolibarr["projects"]["invoices"],
            },
            "invoice_ninja": {
                "clients": ninja["clients"]["clients"],
                "invoices": ninja["invoices"]["invoices"],
                "payments": ninja["payments"]["payments"],
            },
            "nextcloud": {
                "groups": cloud["groups"]["groups"],
                "folders": cloud["uploads"]["folders"],
                "uploads": cloud["uploads"]["uploads"],
            },
        },
    )
    manifest_path = config.DEMO_DATA_ROOT / "seed_manifest.json"
    manifest.save(manifest_path)
    print(f"\nManifest saved: {manifest_path}")
    print("Done.")
    return 0


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(
        description="CINEHAUS German test-environment seeding pipeline")
    parser.add_argument("--dry-run", action="store_true",
                        help="print the plan and change nothing")
    args = parser.parse_args(argv)
    if args.dry_run:
        return run_dry_run()
    return run_full()


if __name__ == "__main__":
    try:
        sys.exit(main())
    except KeyboardInterrupt:
        sys.exit(1)
