"""Typed domain models shared by the generators and the service seeders."""
from __future__ import annotations

from dataclasses import dataclass, field


@dataclass
class InvoiceLine:
    """One invoice or quote position with its own VAT rate."""

    description: str
    quantity: float
    unit_price: float
    vat_rate: float

    @property
    def total_net(self) -> float:
        return round(self.quantity * self.unit_price, 2)


@dataclass
class Company:
    """B2B partner: film distributor, caterer, event agency or tech service."""

    id: int
    name: str
    legal_form: str
    street: str
    zip_code: str
    city: str
    state: str
    country: str
    phone: str
    email: str
    website: str
    iban: str
    vat_id: str
    industry: str
    credit_limit: float
    payment_terms_days: int
    is_customer: bool = False
    is_supplier: bool = False


@dataclass
class Contact:
    """Contact person at a B2B partner company."""

    id: int
    company_id: int
    salutation: str
    first_name: str
    last_name: str
    position: str
    phone: str
    mobile: str
    email: str

    @property
    def full_name(self) -> str:
        return f"{self.first_name} {self.last_name}"


@dataclass
class B2CCustomer:
    """Corporate customer booking cinema events (B2C side of the business)."""

    id: int
    company_name: str
    contact_name: str
    email: str
    phone: str
    address: str
    customer_since: str


@dataclass
class CinemaEvent:
    """Cinema event / project (premiere, screening, corporate event, ...)."""

    id: int
    title: str
    event_type: str
    date: str
    hall: str
    description: str
    capacity: int
    ticket_price: float
    catering_partner_id: int | None
    film_distributor_id: int | None
    status: str


@dataclass
class Invoice:
    """German invoice (Rechnung) with mixed 19% / 7% VAT lines."""

    id: int
    invoice_number: str
    client_id: int
    client_kind: str
    event_id: int | None
    issue_date: str
    due_date: str
    lines: list[InvoiceLine] = field(default_factory=list)
    currency: str = "EUR"
    payment_status: str = "unpaid"

    @property
    def total_net(self) -> float:
        return round(sum(line.total_net for line in self.lines), 2)

    @property
    def total_vat(self) -> float:
        return round(sum(line.total_net * line.vat_rate for line in self.lines), 2)

    @property
    def total_gross(self) -> float:
        return round(self.total_net + self.total_vat, 2)


@dataclass
class Payment:
    """Payment (Zahlung) against an invoice — populates revenue charts."""

    id: int
    invoice_id: int
    amount: float
    payment_date: str
    method: str
    reference: str
