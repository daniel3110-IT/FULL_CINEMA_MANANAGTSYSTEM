"""Dolibarr ERP/CRM seeding — config, partners, products, supply, projects."""
from .client import DolibarrClient
from .configure import configure_dolibarr
from .seed_partners import seed_partners
from .seed_products import seed_products
from .seed_projects import seed_projects
from .seed_supply import seed_supply

__all__ = [
    "DolibarrClient",
    "configure_dolibarr",
    "seed_partners",
    "seed_products",
    "seed_projects",
    "seed_supply",
]
