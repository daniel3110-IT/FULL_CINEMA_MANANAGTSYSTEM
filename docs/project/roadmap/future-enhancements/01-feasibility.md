# Future Enhancements and Feasibility

Ideas beyond the first two priorities. Effort: S is one small change, M several pages, L a project
of its own, XL several projects. The effort is an estimate from reading the code.

| Idea | Features | Benefit | Effort | Needs first | Risk | Recommendation |
|---|---|---|---|---|---|---|
| Real online payment | INT-013 to INT-018 | High | L | Provider contract, booking states (CI-02) | Money, liability | Do after the booking core is fixed |
| Certified security module | POS-007, POS-009 | Legal duty for real sales | L | Provider choice, tax adviser | Fines | Required before real use |
| Card terminal | POS-038, POS-039 | High | M to L | Provider with a usable interface | Dependence on one provider | Do together with payment |
| Receipt printer and drawer | POS-036, POS-037 | High | M | Device choice | Browser cannot always reach devices | Trial with one device |
| Connection to projection systems | CTL-009 to CTL-012, CTL-030 | High for operation | XL | Devices, maker documents, separate network | Safety, warranty | Start read-only |
| Wallet pass | TIX-036 | Medium | M | Real QR codes, provider accounts | Certificates expire | Trial after TIX-033 |
| Installable website | WEB-059 | Medium | M | Fast pages, offline ticket | Old data offline | Later |
| Offline ticket check | TIX-049 | High at events | M | One admission per ticket | Same ticket on two devices | Trial with a short list |
| Order at the seat | GAS-013 | Medium | L | Kitchen display, staff | Disturbance during the film | Trial in one hall before the film starts |
| Price suggestions | AIX-048, PRG-059 | Medium | L | 12 months of real sales | Loss of trust | Suggestions only, fixed limits |
| Visitor forecast | AIX-046, AIX-047 | Medium | M | Real sales history | Wrong staffing | Compare for 3 months before use |
| Local AI model for chat | AIX-052 | Medium | M | Suitable hardware | Slow answers | Keep fixed answers as the base |
| Direct social posting | MKT-041 | Low | M | Account approval by each platform | Terms change often | Export first (MKT-040) |
| Sale by partners | TIX-001, INT-047, INT-053 | Medium | L | API tokens per client, seat holds | Double sale | Only with a concrete partner |
| Passkeys | IAM-016 | Medium | M | Central sign-in | Lost devices | After the second factor |
| Gift cards | SHP-047 | Medium | M | Partial use of vouchers | Tax treatment | After SHP-040 |
| Delivery by post | SHP-030 | Low | M | Online payment, returns | Extra work | Not recommended now |
| Real public transport data | INT-056 | Low | M | Data source and licence | Upkeep | Link to a timetable instead |
| Voice input | AIX-058 | Low | M | Consent, speech model | Noise, privacy | Not recommended now |
| Energy by area | FAC-053 | Medium | L | Meters per area | Cost of installation | Start with monthly values (FAC-052) |
| Ventilation by occupancy | CTL-044 | Medium | XL | Building control | Air quality rules | Only with a specialist company |

## Not planned

| Topic | Reason |
|---|---|
| Several cinema operators in one system | Single-tenant rule |
| Face recognition at admission | Privacy, no need |
| Automatic price changes without approval | Trust, law |
| Production access for AI tools | Project rule |
| New framework or build system | Project rule |

## How an idea moves forward

1. Name one person who needs it and one number that should improve.
2. Check law, privacy and running costs.
3. Build the smallest trial with a set end date.
4. Compare the number before and after.
5. Decide: add to the plan, change or stop.
