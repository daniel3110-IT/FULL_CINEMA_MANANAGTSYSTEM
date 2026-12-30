"""Faker('de_DE')-based engine producing consistent cinema business entities."""
from __future__ import annotations

from datetime import date, timedelta

from faker import Faker

from . import config
from . import data_pool as pool
from .domain_models import (
    B2CCustomer,
    CinemaEvent,
    Company,
    Contact,
    Invoice,
    InvoiceLine,
    Payment,
)


def _slug(text: str) -> str:
    """Lowercase ASCII slug for e-mails and domains (umlauts transliterated)."""
    text = text.lower()
    for src, dst in (("ä", "ae"), ("ö", "oe"), ("ü", "ue"), ("ß", "ss")):
        text = text.replace(src, dst)
    return "".join(ch for ch in text if ch.isalnum() or ch == "-")


class CinemaFaker:
    """Creates German cinema business data with stable, collision-free IDs."""

    def __init__(self) -> None:
        self.faker = Faker(config.SEED_LOCALE)
        self.faker.seed_instance(config.SEED_RANDOM_STATE)
        self.companies: list[Company] = []
        self.contacts: list[Contact] = []
        self.b2c_customers: list[B2CCustomer] = []
        self.events: list[CinemaEvent] = []
        self.invoices: list[Invoice] = []
        self.payments: list[Payment] = []

    # ----------------------------------------------------------- partner data
    def generate_b2b_partners(
        self, count: int = config.COUNT_B2B_PARTNERS
    ) -> list[Company]:
        quotas = [
            ("Filmverleih", pool.FILM_DISTRIBUTORS, False, True),
            ("Catering", pool.CATERING_COMPANIES, False, True),
            ("Eventagentur", pool.EVENT_AGENCIES, True, False),
            ("Projektionstechnik", pool.TECH_SERVICES, False, True),
        ]
        per_group = max(1, count // len(quotas))
        names: list[tuple[str, str, bool, bool]] = []
        for industry, names_pool, is_cust, is_supp in quotas:
            for name in names_pool[:per_group]:
                names.append((name, industry, is_cust, is_supp))
        for extra in pool.FILM_DISTRIBUTORS[per_group:]:
            if len(names) >= count:
                break
            names.append((extra, "Filmverleih", False, True))

        start = config.ID_BAND_PARTNERS[0]
        for i, (name, industry, is_cust, is_supp) in enumerate(names[:count]):
            domain_word = _slug(name.split()[0])
            company = Company(
                id=start + i,
                name=name,
                legal_form=name.rsplit(" ", 1)[-1]
                if name.rsplit(" ", 1)[-1] in ("GmbH", "KG", "e.K.", "AG") else "GmbH",
                street=(
                    f"{self.faker.random_element(pool.STREETS)} "
                    f"{self.faker.random_int(1, 180)}"
                ),
                zip_code=self.faker.postcode(),
                city=self.faker.city(),
                state=self.faker.state(),
                country="Deutschland",
                phone=self.faker.phone_number(),
                email=f"kontakt@{domain_word}.de",
                website=f"www.{domain_word}.de",
                iban=self.faker.iban(),
                vat_id="DE" + str(self.faker.random_int(100000000, 999999999)),
                industry=industry,
                credit_limit=self.faker.random_int(5, 50) * 1000,
                payment_terms_days=self.faker.random_element([14, 30, 60]),
                is_customer=is_cust,
                is_supplier=is_supp,
            )
            self.companies.append(company)
        return self.companies

    def generate_contacts(self) -> list[Contact]:
        contact_id = config.ID_BAND_CONTACTS[0]
        for company in self.companies:
            for _ in range(self.faker.random_int(1, 2)):
                salutation = self.faker.random_element(["Herr", "Frau"])
                first = self.faker.random_element(
                    pool.MALE_FIRST_NAMES if salutation == "Herr"
                    else pool.FEMALE_FIRST_NAMES
                )
                last = self.faker.random_element(pool.LAST_NAMES)
                domain_word = _slug(company.name.split()[0])
                self.contacts.append(
                    Contact(
                        id=contact_id,
                        company_id=company.id,
                        salutation=salutation,
                        first_name=first,
                        last_name=last,
                        position=self.faker.random_element(
                            pool.POSITIONS_BY_INDUSTRY.get(
                                company.industry, ["Geschäftsführer"]
                            )
                        ),
                        phone=self.faker.phone_number(),
                        mobile=self.faker.phone_number(),
                        email=f"{_slug(first)}.{_slug(last)}@{domain_word}.de",
                    )
                )
                contact_id += 1
        return self.contacts

    # ------------------------------------------------------------- B2C side
    def generate_b2c_customers(
        self, count: int = config.COUNT_B2C_CUSTOMERS
    ) -> list[B2CCustomer]:
        start = config.ID_BAND_CLIENTS[0]
        for i, name in enumerate(pool.B2C_COMPANIES[:count]):
            salutation = self.faker.random_element(["Herr", "Frau"])
            first = self.faker.random_element(
                pool.MALE_FIRST_NAMES if salutation == "Herr"
                else pool.FEMALE_FIRST_NAMES
            )
            last = self.faker.random_element(pool.LAST_NAMES)
            domain_word = _slug(name.split()[0])
            self.b2c_customers.append(
                B2CCustomer(
                    id=start + i,
                    company_name=name,
                    contact_name=f"{first} {last}",
                    email=f"{_slug(first)}.{_slug(last)}@{domain_word}.de",
                    phone=self.faker.phone_number(),
                    address=(
                        f"{self.faker.random_element(pool.STREETS)} "
                        f"{self.faker.random_int(1, 180)}, "
                        f"{self.faker.postcode()} {self.faker.city()}"
                    ),
                    customer_since=(
                        date(2023, 1, 1)
                        + timedelta(days=self.faker.random_int(0, 900))
                    ).isoformat(),
                )
            )
        return self.b2c_customers

    # ---------------------------------------------------------- events
    def generate_events(
        self, count: int = config.COUNT_EVENTS, companies: list[Company] | None = None
    ) -> list[CinemaEvent]:
        companies = companies if companies is not None else self.companies
        catering_ids = [c.id for c in companies if c.industry == "Catering"]
        distributor_ids = [c.id for c in companies if c.industry == "Filmverleih"]
        start = config.ID_BAND_PROJECTS[0]
        for i, title in enumerate(pool.EVENT_TITLES[:count]):
            event_type = next(
                (t for prefix, t in pool.EVENT_TYPE_PREFIXES if title.startswith(prefix)),
                "Special Screening",
            )
            capacity = pool.EVENT_CAPACITIES[i % len(pool.EVENT_CAPACITIES)]
            hall = pool.HALLS[i % len(pool.HALLS)]
            event_date = date(2026, 1, 20) + timedelta(days=i * 23)
            needs_catering = event_type in ("Corporate Event", "Gala", "Open-Air")
            self.events.append(
                CinemaEvent(
                    id=start + i,
                    title=title,
                    event_type=event_type,
                    date=event_date.isoformat(),
                    hall=hall,
                    description=(
                        f"{event_type} im {hall} mit {capacity} Plätzen. "
                        f"{self.faker.random_element(pool.EVENT_DESCRIPTION_ENDINGS)}"
                    ),
                    capacity=capacity,
                    ticket_price=pool.TICKET_PRICES[i % len(pool.TICKET_PRICES)],
                    catering_partner_id=(
                        self.faker.random_element(catering_ids)
                        if needs_catering and catering_ids else None
                    ),
                    film_distributor_id=(
                        self.faker.random_element(distributor_ids)
                        if distributor_ids else None
                    ),
                    status=pool.EVENT_STATUSES[i % len(pool.EVENT_STATUSES)],
                )
            )
        return self.events

    # -------------------------------------------------------- invoices
    def generate_invoices(
        self,
        count: int = config.COUNT_INVOICES,
        companies: list[Company] | None = None,
        b2c_customers: list[B2CCustomer] | None = None,
        events: list[CinemaEvent] | None = None,
    ) -> list[Invoice]:
        companies = companies if companies is not None else self.companies
        b2c_customers = b2c_customers if b2c_customers is not None else self.b2c_customers
        events = events if events is not None else self.events
        start = config.ID_BAND_INVOICES[0]
        ticket_desc, ticket_rate = pool.INVOICE_ITEM_POOL[0]
        other_items = pool.INVOICE_ITEM_POOL[1:]

        for i in range(count):
            issue = date(2026, 1, 10) + timedelta(days=i * 9)
            due = issue + timedelta(days=30)
            if i % 3 == 0 and b2c_customers:
                client = b2c_customers[i % len(b2c_customers)]
                client_id, kind = client.id, "b2c"
            else:
                company = companies[i % len(companies)]
                client_id, kind = company.id, "company"

            lines: list[InvoiceLine] = [
                InvoiceLine(
                    description=ticket_desc,
                    quantity=self.faker.random_int(20, 120),
                    unit_price=self.faker.random_element([8.5, 9.5, 11.0, 12.5]),
                    vat_rate=ticket_rate,
                )
            ]
            for _ in range(self.faker.random_int(1, 2)):
                desc, rate = self.faker.random_element(other_items)
                lines.append(
                    InvoiceLine(
                        description=desc,
                        quantity=self.faker.random_int(1, 12),
                        unit_price=float(self.faker.random_element(
                            [45.0, 60.0, 95.0, 120.0, 180.0, 240.0, 350.0]
                        )),
                        vat_rate=rate,
                    )
                )
            self.invoices.append(
                Invoice(
                    id=start + i,
                    invoice_number=f"RE-2026-{i + 1:04d}",
                    client_id=client_id,
                    client_kind=kind,
                    event_id=events[i % len(events)].id if events else None,
                    issue_date=issue.isoformat(),
                    due_date=due.isoformat(),
                    lines=lines,
                )
            )
        return self.invoices

    # -------------------------------------------------------- payments
    def generate_payments(self, invoices: list[Invoice] | None = None) -> list[Payment]:
        invoices = invoices if invoices is not None else self.invoices
        start = config.ID_BAND_PAYMENTS[0]
        idx = 0
        for i, inv in enumerate(invoices):
            if i % 5 == 4:  # every 5th invoice stays unpaid -> ~80% paid
                inv.payment_status = "unpaid"
                continue
            issue = date.fromisoformat(inv.issue_date)
            pay_date = issue + timedelta(days=self.faker.random_int(1, 25))
            if i % 7 == 3:
                amount = round(inv.total_gross * self.faker.random_int(60, 85) / 100, 2)
                inv.payment_status = "partial"
            else:
                amount = inv.total_gross
                inv.payment_status = "paid"
            self.payments.append(
                Payment(
                    id=start + idx,
                    invoice_id=inv.id,
                    amount=amount,
                    payment_date=pay_date.isoformat(),
                    method=self.faker.random_element(pool.PAYMENT_METHODS),
                    reference=f"ZAHL-{inv.invoice_number}",
                )
            )
            idx += 1
        return self.payments
