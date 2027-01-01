# PRG: Films, Scheduling, Halls, Rights

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| PRG-001 | Film record | Staff create a film with title, length, age rating, format and language. | `admin_films` | P1 | exists |
| PRG-002 | Required fields | A film without length or age rating cannot be scheduled. | `films` | P1 | new |
| PRG-003 | Length in minutes | The length is stored as a number. Today it is free text, which two functions read differently. | `films.duration` | P1 | new |
| PRG-004 | Film texts in both languages | Missing English titles and texts are listed. | `films.title_en` | P1 | partial |
| PRG-005 | Import film data | Staff import data by title or IMDb number and check it before saving. | `admin_imdb` | P2 | partial |
| PRG-006 | Poster upload | A poster is checked for size and shape and stored in all sizes needed. | `poster.php` | P1 | partial |
| PRG-007 | Poster source and rights | Each poster stores its source and right of use. | `films.poster_url` | P1 | new |
| PRG-008 | Film versions | Original, dubbed and subtitled versions belong to one film. | `films.language` | P2 | new |
| PRG-009 | Duplicate films | The system warns when a film with the same title and year exists. | `films` | P2 | new? |
| PRG-010 | Archive a film | Archived films keep their history and leave the programme. | `films.is_active` | P1 | exists |
| PRG-011 | Film list with pages | The list loads 50 films at a time with search and sorting. | `admin_films` | P1 | partial? |
| PRG-012 | Change several films | Staff change status or category of several films at once. | `admin_films` | P3 | new |
| PRG-013 | Film team and cast | People are linked to films and can be searched. | `film_cast_crew` | P2 | exists |
| PRG-014 | Film series | Staff group films into a series with start and end. | `film_collections` | P2 | exists |
| PRG-015 | Schedule grid | Halls are rows, times are columns, and screenings are blocks. | `admin_schedule` | P1 | exists |
| PRG-016 | Move by dragging | A block can be moved to another time or hall; a form offers the same. | PRG-015 | P2 | new? |
| PRG-017 | Overlap check | A screening cannot overlap another one in the same hall. | `hall_check_conflicts()` | P1 | partial |
| PRG-018 | Check after midnight | Late screenings are compared with the next day. Today only the same date is checked. | PRG-017 | P1 | new |
| PRG-019 | Format check | A 3D or IMAX film in an unsuitable hall gives a warning. | `hall_supports_format()` | P1 | exists |
| PRG-020 | Cleaning time | The time between screenings depends on the hall. | `default_cleaning_buffer_minutes` | P1 | exists |
| PRG-021 | Time for advertising | Advertising and trailer time is part of the screening length. | `films.duration` | P1 | new |
| PRG-022 | Staggered starts | The grid warns when more than 3 halls start within 5 minutes. | PRG-015 | P2 | new |
| PRG-023 | Youth protection in planning | A children's film that ends after 20:00 gives a notice. | TIX-013 | P2 | new |
| PRG-024 | Alcohol advertising | Advertising for alcohol is planned only after 18:00. | PRG-021 | P1 | new |
| PRG-025 | Draft and publish | A week is planned as a draft and published in one step. | `screenings` | P1 | new |
| PRG-026 | Compare versions | Before publishing staff see what changes. | PRG-025 | P2 | new |
| PRG-027 | Undo | The last 10 planning steps can be undone. | PRG-025 | P2 | new |
| PRG-028 | Copy a week | A week is copied to another week, and conflicts are listed. | `admin_schedule` | P2 | new? |
| PRG-029 | Automatic plan | The system fills empty days and shows a preview first. | `schedule_generator.php` | P2 | partial |
| PRG-030 | Rules for the plan | Staff set earliest start, latest end and films per day. | PRG-029 | P2 | partial |
| PRG-031 | Plan by demand | The proposal uses sales of the last weeks and gives reasons. | PRG-029 | P3 | new |
| PRG-032 | Protect sold screenings | A screening with sold tickets cannot be moved or deleted without a follow-up step. | TIX-043 | P1 | new? |
| PRG-033 | Cancel a screening | Cancelling asks for a reason and starts refunds and messages. | TIX-043 | P1 | new |
| PRG-034 | Additional screening | A sold-out film offers free halls for another date. | PRG-015 | P2 | new |
| PRG-035 | Event screenings | A screening can be linked to a special with its own price. | `screenings.special_id` | P1 | exists |
| PRG-036 | Private booking | A hall is blocked for a private event with contact and price. | `organizations` | P2 | new |
| PRG-037 | Hall rental request | Companies send a request; staff create an offer from it. | PRG-036 | P2 | new |
| PRG-038 | Print the schedule | Day and week can be printed for staff. | `admin_schedule` | P2 | new? |
| PRG-039 | Schedule as calendar | Staff subscribe to the schedule as a calendar. | `schedule_ics` | P3 | partial? |
| PRG-040 | Programme for partners | The programme is available as a documented data feed. | `app/api/index.php` | P3 | partial |
| PRG-041 | Hall management | Staff create, change, copy and archive halls. | `admin_halls` | P1 | exists |
| PRG-042 | Delete protection | A hall with screenings cannot be deleted. | `hall_delete()` | P1 | exists |
| PRG-043 | Seat plan editor | Staff draw rows, aisles and seat types and see the number of seats. | `seats` | P1 | partial? |
| PRG-044 | Seat plan versions | A changed plan applies from a date; sold tickets keep their seats. | PRG-043 | P1 | new |
| PRG-045 | Broken seats | A broken seat is blocked and creates a repair task. | `maintenance_tasks` | P1 | new |
| PRG-046 | Capacity check | The number of seats in the plan equals the stored capacity; differences are shown. | `halls.total_capacity` | P2 | new |
| PRG-047 | Hall closure | A closed hall shows all affected screenings. | `halls.status` | P1 | partial |
| PRG-048 | Free seating | Halls without fixed seats sell a number of places. | `halls.seating_mode` | P2 | partial |
| PRG-049 | Hall data in one place | Website, map and planning use the same hall names and numbers. | `halls`, `facility_rooms` | P1 | new |
| PRG-050 | Licence period | Each film stores the start and end of its licence. | `films` | P1 | new |
| PRG-051 | Licence warning | A screening outside the licence period is refused. | PRG-050 | P1 | new |
| PRG-052 | Distributor | Films are linked to a distributor with contact and terms. | `organizations` | P2 | new |
| PRG-053 | Rental terms | The share of the distributor is stored per film and week. | PRG-052 | P1 | new |
| PRG-054 | Distributor report | The weekly report lists screenings, guests and revenue per film. | PRG-053 | P1 | new |
| PRG-055 | Key overview | Keys show film, hall, start and end, and expired ones are marked. | `kdm_keys` | P1 | partial |
| PRG-056 | Missing key warning | A screening without a valid key is reported 48 hours earlier. | PRG-055 | P1 | new |
| PRG-057 | Film performance | A page shows occupancy and revenue per film and week. | `admin_statistics` | P2 | partial |
| PRG-058 | Price rules | Rules depend on film, hall, weekday and time. | `pricing_rules` | P1 | exists |
| PRG-059 | Test a price rule | Staff see the resulting price for a chosen screening before saving. | PRG-058 | P1 | new |
| PRG-060 | Public holiday prices | Holidays use their own price rule. | `holidays` | P2 | new |
