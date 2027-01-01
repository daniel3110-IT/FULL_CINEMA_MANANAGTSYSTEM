# FAC: Facility, Maintenance, Parking, Maps

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point. Inspection duties need confirmation by an expert.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| FAC-001 | Task list | Tasks show title, room, priority, due date and person. | `admin_maintenance` | P1 | partial |
| FAC-002 | Create a task | A task needs a title, area and priority. | `maintenance_tasks` | P1 | exists |
| FAC-003 | Change a task | Staff change status, person and date. Today tasks can only be created. | `admin_maintenance.php` | P1 | new |
| FAC-004 | Complete a task | Completing stores person, time and result. | `completed_date` | P1 | new |
| FAC-005 | Repeated tasks | The next task is created when one is completed. | `frequency` | P1 | new |
| FAC-006 | Overdue tasks | Overdue tasks are listed first. | `scheduled_date` | P1 | new |
| FAC-007 | My tasks | Each person sees their own tasks on the phone. | `assigned_to` | P2 | new |
| FAC-008 | Photos | Photos are added before and after a repair. | `attachment_path` | P2 | new |
| FAC-009 | Report by QR code | Staff scan a code on a device and report a fault. | `facility_equipment` | P2 | new |
| FAC-010 | Report by guests | Guests report a fault on a simple page. | `contact_requests` | P3 | new |
| FAC-011 | Checklists | A task can contain several steps. | FAC-002 | P2 | new |
| FAC-012 | Calendar | Tasks are shown by week and month. | FAC-001 | P2 | new |
| FAC-013 | Link to screenings | A repair in a hall shows affected screenings. | PRG-047 | P1 | new |
| FAC-014 | Costs | Hours and material are recorded per task. | FAC-004 | P3 | new |
| FAC-015 | Error text | Errors are explained in plain words. Today a database message can appear. | `admin_maintenance.php` | P1 | partial |
| FAC-016 | Equipment list | Devices show type, room, serial number and state. | `facility_equipment` | P1 | partial |
| FAC-017 | Equipment page | A device shows its history, documents and tasks. | FAC-016 | P2 | new |
| FAC-018 | Warranty | Warranties ending within 60 days are listed. | `warranty_until` | P2 | new |
| FAC-019 | Inspection dates | Inspections due within 30 days are listed. | `next_inspection` | P1 | partial |
| FAC-020 | Inspection record | Date, inspector, result and document are stored. | FAC-019 | P1 | new |
| FAC-021 | Fire protection | Extinguishers, doors and alarms have their own inspection plan. | FAC-019 | P1 | new |
| FAC-022 | Lifts | Lift inspections and failures are recorded. | FAC-019 | P1 | new |
| FAC-023 | Emergency lighting | Tests are recorded per area. | FAC-019 | P1 | new |
| FAC-024 | Service companies | Companies have contact, contract and response time. | `organizations` | P2 | new |
| FAC-025 | Order a service | A task is sent to a company by e-mail. | FAC-024 | P2 | new |
| FAC-026 | Spare parts | Parts have a stock and a limit. | `facility_equipment` | P3 | new |
| FAC-027 | Cleaning plan | Rooms have cleaning times and a record. | `maintenance_tasks` | P1 | new |
| FAC-028 | Toilet checks | Checks are confirmed on site by phone. | FAC-027 | P2 | new |
| FAC-029 | Cleaning between films | Cleaning staff see which hall ends next. | CTL-050 | P1 | new |
| FAC-030 | Room list | Rooms show number, floor, type and size. | `facility_rooms` | P1 | exists |
| FAC-031 | One room list | The map and the database use the same rooms. Today both keep their own list. | `map-data.php` | P1 | partial |
| FAC-032 | Staff map | Staff see all areas of the building. | `facility_map` | P1 | exists |
| FAC-033 | Map open at once | The map is visible without opening a card. | `mc_accordion.js` | P1 | partial |
| FAC-034 | Map search | A room is found by name or number. | FAC-032 | P2 | new? |
| FAC-035 | Tasks on the map | Open tasks appear in their room. | FAC-001 | P2 | new |
| FAC-036 | Visitor map | Guests see only public areas. | `galerie` | P1 | exists |
| FAC-037 | Map labels | Labels do not overlap symbols at the first zoom level. | `map-core.js` | P2 | partial |
| FAC-038 | Simple map controls | Guests see at most 8 controls; the rest is in a menu. | `map-ui.js` | P2 | partial |
| FAC-039 | No staff-only boxes | The visitor map leaves out areas marked as employee only. | `map-renderer.php` | P2 | partial |
| FAC-040 | Map as a list | All public places are also listed as text. | FAC-036 | P1 | new |
| FAC-041 | Accessible routes | The map shows lifts, ramps and accessible toilets. | FAC-036 | P1 | partial? |
| FAC-042 | Escape plans | Plans can be printed per floor. Approval needed. | `map-data.php` | P2 | new |
| FAC-043 | People in the building | The number of guests per area is estimated from admissions. | TIX-050 | P2 | new |
| FAC-044 | Capacity limit | A warning appears before a limit is reached. | FAC-043 | P1 | new |
| FAC-045 | Parking overview | Free and used spaces are shown per zone. | `parking_spaces` | P2 | partial |
| FAC-046 | Parking prices | Prices are shown and managed per zone. | `hourly_rate` | P2 | partial |
| FAC-047 | Parking with ticket | Guests get a discount with a valid ticket. | TIX-033 | P3 | new |
| FAC-048 | Reserve parking | Guests reserve a space with the ticket. | `reserved_until` | P3 | new |
| FAC-049 | Accessible parking | Accessible spaces are shown separately. | `space_type` | P1 | partial |
| FAC-050 | Charging points | The state of charging points is shown. | `ev_charging` | P3 | partial |
| FAC-051 | Public transport | The next connections after the film are shown. | `map_bus.php` | P4 | partial |
| FAC-052 | Energy use | Meter values are recorded per month. | new | P3 | new |
| FAC-053 | Energy by area | Use is compared between halls and areas. | FAC-052 | P4 | new |
| FAC-054 | Waste | Waste quantities are recorded per type. | FAC-052 | P4 | new |
| FAC-055 | Keys | Keys are issued, returned and blocked. | STF-056 | P2 | new |
| FAC-056 | Visitors and companies | External people sign in and out. | new | P2 | new |
| FAC-057 | Incident book | Accidents and incidents are recorded with limited access. | new | P1 | new |
| FAC-058 | First aid | First-aid boxes have a place and a check date. | FAC-019 | P2 | new |
| FAC-059 | Documents | Plans and manuals are linked to rooms and devices. | `nextcloud` | P3 | new |
| FAC-060 | Facility report | A monthly report shows open, closed and overdue tasks. | FAC-001 | P2 | new |
