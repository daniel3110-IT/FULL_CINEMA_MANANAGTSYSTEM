# Project Vision

Revised 2027-01-01. Replaces version 1.0, which described a product for many cinema operators. The
system serves one operator (single-tenant since Rev. 57).

## 1. Goal

CineHouse is the complete system of one cinema: website, booking, box office, food, hall control,
displays, staff and reports. `cinehaus` is the technical name in code and containers, CineHouse the
public name (ADR-Rev84-04).

## 2. What it should achieve

| For | Result |
|---|---|
| Guests | Find a film, book seats and enter without help |
| Members | See tickets, points and benefits in one place |
| Box office | Sell two tickets in at most four touches before payment |
| Managers | Plan programme and staff without conflicts |
| Technicians | See the real state of every hall |
| Accounting | Receive complete and correct daily figures |

## 3. Principles

1. Prices, free seats and payment states are decided on the server.
2. The core works when every external system is switched off.
3. One seat is sold once, on every channel.
4. The system says honestly what is simulated, failed or switched off.
5. Colours come only from `app/assets/css/tokens.css`.
6. Public and staff pages exist in German and English.
7. Production is operated by people, without AI tools.

## 4. Limits

- One operator. Business customers are stored as organisations, not as tenants.
- PHP 8.5, MariaDB 11.4 and Apache 2.4; no framework, package manager or content delivery network.
- Security module, card terminal and projection systems are simulated today. Real use needs the steps in
  the [feasibility list](../../roadmap/future-enhancements/01-feasibility.md).

## 5. Related

- [Personas and roles](03_user_personas_and_roles.md)
- [Architecture](../02_Architecture_and_SystemDesign/01_high_level_architecture.md)
- [Roadmap](../../roadmap/README.md)
