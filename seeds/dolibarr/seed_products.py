"""Seed German gastro/shop products (snacks, drinks) into Dolibarr.

Follows the CINEHAUS convention: category tree CineHouse_Gastro with 5 buckets,
products linked via /categories/{id}/objects/product/{pid}, net prices
(gross / 1.19) and tva_tx = 19. Idempotent: existing categories/products are reused.
"""
from __future__ import annotations

from .client import DolibarrClient

GASTRO_TREE = "CineHouse_Gastro"
GASTRO_CATEGORIES = [
    "Popcorn & Snacks",
    "Süßwaren",
    "Kaltgetränke",
    "Heißgetränke",
    "Bier & Alkohol",
]

# (ref, label, bucket, gross_price_eur, description)
GASTRO_PRODUCTS = [
    # ---------------------------------------------------- Popcorn & Snacks
    ("GASTRO-PO-001", "Popcorn klassisch (klein)", "Popcorn & Snacks", 3.90,
     "Frisch gepopptes Popcorn, süß oder gesalzen. Tags: klassiker"),
    ("GASTRO-PO-002", "Popcorn klassisch (groß)", "Popcorn & Snacks", 5.90,
     "Große Tüte frisch gepopptes Popcorn. Tags: bestseller"),
    ("GASTRO-PO-003", "Popcorn mit Butter (groß)", "Popcorn & Snacks", 6.50,
     "Frisches Popcorn mit zerlassener Butter. Tags: bestseller"),
    ("GASTRO-PO-004", "Nachos mit Käsesauce", "Popcorn & Snacks", 5.50,
     "Knusprige Nachos mit warmer Käsesauce. Tags: bestseller"),
    ("GASTRO-PO-005", "Tortilla-Chips gesalzen", "Popcorn & Snacks", 3.50,
     "Knusprige Tortilla-Chips, leicht gesalzen. Tags: snack"),
    ("GASTRO-PO-006", "Snack-Mix (Erdnüsse, Cashew, Salzgebäck)", "Popcorn & Snacks", 3.90,
     "Geröstete Nüsse und Salzgebäck. Tags: snack"),
    # ----------------------------------------------------------- Süßwaren
    ("GASTRO-SW-001", "Fruchtgummis (Tüte)", "Süßwaren", 2.90,
     "Bunte Fruchtgummis, 150 g Beutel. Tags: klassiker"),
    ("GASTRO-SW-002", "Schokolinsen (Becher)", "Süßwaren", 3.50,
     "Schokolinsen im Kinobecher, 200 g. Tags: bestseller"),
    ("GASTRO-SW-003", "Vollmilch-Schokoriegel", "Süßwaren", 2.20,
     "Vollmilchschokolade, 100 g Riegel. Tags: snack"),
    ("GASTRO-SW-004", "Salzige Lakritz (Tüte)", "Süßwaren", 2.90,
     "Salziges Lakritz, 150 g Beutel. Tags: snack"),
    ("GASTRO-SW-005", "Waffeleis-Schokolade", "Süßwaren", 2.50,
     "Waffel mit Schokoladenüberzug. Tags: klassiker"),
    ("GASTRO-SW-006", "Bonbons bunt (Tüte)", "Süßwaren", 1.90,
     "Fruchtbonbons, 120 g Beutel. Tags: snack"),
    # --------------------------------------------------------- Kaltgetränke
    ("GASTRO-KG-001", "Cola 0,5 l", "Kaltgetränke", 3.50,
     "Cola, 0,5 l Becher mit Eis. Tags: bestseller"),
    ("GASTRO-KG-002", "Cola light 0,5 l", "Kaltgetränke", 3.50,
     "Cola light, 0,5 l Becher mit Eis. Tags: getraenk"),
    ("GASTRO-KG-003", "Orangenlimonade 0,5 l", "Kaltgetränke", 3.50,
     "Orangenlimonade, 0,5 l Becher mit Eis. Tags: getraenk"),
    ("GASTRO-KG-004", "Zitronenlimonade 0,5 l", "Kaltgetränke", 3.50,
     "Zitronenlimonade, 0,5 l Becher mit Eis. Tags: getraenk"),
    ("GASTRO-KG-005", "Mineralwasser still 0,5 l", "Kaltgetränke", 2.80,
     "Stilles Mineralwasser, 0,5 l Flasche. Tags: getraenk"),
    ("GASTRO-KG-006", "Apfelschorle 0,5 l", "Kaltgetränke", 3.20,
     "Apfelsaftschorle, 0,5 l Becher. Tags: getraenk"),
    ("GASTRO-KG-007", "Eistee Pfirsich 0,5 l", "Kaltgetränke", 3.40,
     "Eistee Pfirsich, 0,5 l Becher mit Eis. Tags: neu"),
    # --------------------------------------------------------- Heißgetränke
    ("GASTRO-HG-001", "Kaffee 0,2 l", "Heißgetränke", 2.80,
     "Frisch gebrühter Kaffee, 0,2 l. Tags: klassiker"),
    ("GASTRO-HG-002", "Cappuccino 0,2 l", "Heißgetränke", 3.50,
     "Cappuccino mit Milchschaum, 0,2 l. Tags: bestseller"),
    ("GASTRO-HG-003", "Latte Macchiato 0,3 l", "Heißgetränke", 3.90,
     "Latte Macchiato im Glas, 0,3 l. Tags: bestseller"),
    ("GASTRO-HG-004", "Schwarztee 0,2 l", "Heißgetränke", 2.60,
     "Schwarzer Tee, 0,2 l. Tags: getraenk"),
    ("GASTRO-HG-005", "Kräutertee 0,2 l", "Heißgetränke", 2.60,
     "Kräutertee, 0,2 l. Tags: getraenk"),
    ("GASTRO-HG-006", "Heiße Schokolade 0,2 l", "Heißgetränke", 3.20,
     "Heiße Schokolade mit Sahnehaube, 0,2 l. Tags: klassiker"),
    # -------------------------------------------------------- Bier & Alkohol
    ("GASTRO-AL-001", "Pils 0,33 l", "Bier & Alkohol", 4.20,
     "Frisch gezapftes Pils, 0,33 l. Tags: bestseller"),
    ("GASTRO-AL-002", "Weißbier 0,5 l", "Bier & Alkohol", 4.90,
     "Hefeweißbier, 0,5 l. Tags: getraenk"),
    ("GASTRO-AL-003", "Radler 0,33 l", "Bier & Alkohol", 3.90,
     "Radler, 0,33 l. Tags: getraenk"),
    ("GASTRO-AL-004", "Rotwein 0,15 l", "Bier & Alkohol", 5.50,
     "Trockener Rotwein, 0,15 l Glas. Tags: getraenk"),
    ("GASTRO-AL-005", "Weißwein 0,15 l", "Bier & Alkohol", 5.50,
     "Trockener Weißwein, 0,15 l Glas. Tags: getraenk"),
    ("GASTRO-AL-006", "Sekt 0,1 l", "Bier & Alkohol", 4.90,
     "Trockener Sekt, 0,1 l Glas. Tags: klassiker"),
]


def _ensure_category(client: DolibarrClient, by_label: dict,
                     label: str, parent_id: int | None = None) -> int | None:
    if label in by_label:
        return by_label[label]
    payload: dict = {"label": label, "type": 0}
    if parent_id:
        payload["parent_id"] = parent_id
    res = client.request("POST", "categories", json=payload)
    cat_id = client.extract_id(res["data"]) if res["ok"] else None
    if cat_id:
        by_label[label] = int(cat_id)
    return int(cat_id) if cat_id else None


def seed_products(client: DolibarrClient) -> dict:
    """Creates the gastro category tree and the 30 snack/drink products."""
    cat_rows: list[dict] = []
    prod_rows: list[dict] = []
    link_rows: list[dict] = []

    # 1) existing categories -> label map
    by_label: dict = {}
    list_res = client.request("GET", "categories",
                              params={"type": 0, "limit": 1000})
    if list_res["ok"] and isinstance(list_res["data"], list):
        for cat in list_res["data"]:
            if isinstance(cat, dict) and cat.get("label") is not None:
                by_label[str(cat["label"])] = int(cat["id"])

    parent_id = _ensure_category(client, by_label, GASTRO_TREE)
    cat_rows.append({"label": GASTRO_TREE, "id": parent_id,
                     "ok": bool(parent_id)})
    bucket_ids: dict = {}
    for bucket in GASTRO_CATEGORIES:
        cid = _ensure_category(client, by_label, bucket, parent_id)
        bucket_ids[bucket] = cid
        cat_rows.append({"label": bucket, "id": cid, "ok": bool(cid)})

    # 2) existing products -> ref map
    by_ref: dict = {}
    prod_list = client.request("GET", "products", params={"limit": 1000})
    if prod_list["ok"] and isinstance(prod_list["data"], list):
        for prod in prod_list["data"]:
            if isinstance(prod, dict) and prod.get("ref"):
                by_ref[str(prod["ref"])] = int(prod["id"])

    # 3) upsert products + category link
    for ref, label, bucket, gross, desc in GASTRO_PRODUCTS:
        payload = {
            "ref": ref,
            "label": label,
            "type": 0,
            "status": 1,
            "description": desc,
            "price": round(gross / 1.19, 6),  # net (gross / 1.19)
            "tva_tx": 19.0,
        }
        pid = by_ref.get(ref)
        if pid:
            res = client.request("PUT", f"products/{pid}", json=payload)
            ok = res["ok"]
        else:
            res = client.request("POST", "products", json=payload)
            pid = client.extract_id(res["data"]) if res["ok"] else None
            ok = bool(pid)
        prod_rows.append({
            "ref": ref,
            "label": label,
            "dolibarr_id": pid,
            "bucket": bucket,
            "ok": bool(ok and pid),
            "error": res.get("error"),
        })
        cid = bucket_ids.get(bucket)
        if pid and cid:
            lres = client.request(
                "POST", f"categories/{cid}/objects/product/{pid}")
            link_rows.append({
                "ref": ref,
                "category_id": cid,
                "ok": lres["ok"],
                "error": None if lres["ok"] else lres.get("error"),
            })

    return {
        "tree": GASTRO_TREE,
        "categories": cat_rows,
        "products": prod_rows,
        "links": link_rows,
    }
