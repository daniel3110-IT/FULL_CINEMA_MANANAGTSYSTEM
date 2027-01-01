# CTL: Cinema Control, Projection, Hall Technology

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.
Safety functions in this list never replace the certified alarm system of the building.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| CTL-001 | Hall overview | One tile per hall shows film, start, state and occupancy. | `cinema_control_halls()` | P1 | exists |
| CTL-002 | Correct state names | Tiles show readable states in both languages. The trailer phase returns the text `trailer_url` today. | `hall_state_derive()` | P1 | partial |
| CTL-003 | Live update | Tiles refresh every 10 seconds and show the time of the last update. | `cinema_control` | P1 | partial? |
| CTL-004 | Sold and admitted guests | The tile counts seats, leaves out cancelled bookings and uses the status set by the ticket scan. | TIX-050 | P1 | partial |
| CTL-005 | Time remaining | A bar shows elapsed and remaining minutes. | CTL-001 | P2 | partial |
| CTL-006 | Hall filter | Staff show one hall or a group; the choice is kept. | CTL-001 | P2 | partial? |
| CTL-007 | Problem first | Halls with a fault move to the front. | CTL-001 | P2 | new |
| CTL-008 | Real or simulated | Every value is marked as real or simulated. | `cinema_hw_bridge.php` | P1 | new |
| CTL-009 | Lighting | Staff choose a light scene and see the confirmed state. | `hw_send()` | P1 | partial |
| CTL-010 | Curtain and masking | Staff control both and see the end position. | `hw_send()` | P2 | partial |
| CTL-011 | Picture source | Staff switch between film server, computer and microphone. | `hw_send()` | P2 | partial |
| CTL-012 | Volume | Staff change the volume within a fixed range. | `hw_send()` | P2 | new |
| CTL-013 | Scenes | One button runs several commands, for example for cleaning. | CTL-009 | P2 | new |
| CTL-014 | Automatic sequence | Light and curtain follow the schedule and can be stopped by hand. | CTL-013 | P3 | new |
| CTL-015 | Timeline | The sequence of advertising, trailers and film is shown per hall. | `_tab_timeline.php` | P2 | partial |
| CTL-016 | Command result | A failed command shows the reason and what to do. | `hw_send()` | P1 | partial |
| CTL-017 | Command log | Each command is logged with person, hall and result. | `audit_log` | P1 | exists |
| CTL-018 | Read-only view | Staff without technical rights see states but cannot send commands. | `rbac_map.php` | P1 | partial? |
| CTL-019 | Evacuation button | The button says clearly what it triggers. Today it only writes a log entry and reports success. | `cinema_control_api.php` | P1 | partial |
| CTL-020 | Evacuation procedure | The page shows steps, assembly points and contacts, also without a network. | CTL-019 | P1 | new |
| CTL-021 | Evacuation drill | A drill is marked as such and recorded with its duration. | CTL-020 | P2 | new |
| CTL-022 | Delayed start | Staff delay a start; website, displays and guests are updated. Missing data gives an error. | `delay_start` | P1 | partial |
| CTL-023 | Interrupted screening | Staff record an interruption with time and reason. | `screenings` | P1 | new |
| CTL-024 | Compensation | Guests of a failed screening get a voucher or refund. Today the button only writes a log entry. | TIX-043 | P1 | partial |
| CTL-025 | Block a seat | A blocked seat stays blocked until released. Today the block ends after 5 minutes. | TIX-056 | P1 | partial |
| CTL-026 | Announcement | A text is read aloud or shown in chosen areas. Today it is only logged. | `pa_announce` | P2 | partial |
| CTL-027 | Standard announcements | Common announcements exist in both languages. | CTL-026 | P3 | new |
| CTL-028 | Key status | Keys show valid, ending soon or expired. | `kdm_status()` | P1 | exists |
| CTL-029 | Key import | A key file is read and assigned to film and hall. | `kdm_keys` | P2 | new |
| CTL-030 | Film packages | The list shows film packages per server with size and check result. | `_tab_dcp_kdm.php` | P2 | partial |
| CTL-031 | Package missing | A planned film without a package is reported 48 hours earlier. | PRG-056 | P1 | new |
| CTL-032 | Storage space | Free space per server is shown with a limit. | CTL-030 | P2 | new |
| CTL-033 | Playlist per screening | Staff arrange advertising, trailers and film and see the total length. | PRG-021 | P2 | new |
| CTL-034 | Trailer by age rating | Trailers that do not fit the age rating of the film are refused. | CTL-033 | P1 | new |
| CTL-035 | Advertising proof | Each advertisement shown is recorded with hall and time. | `sponsor_contracts` | P2 | new |
| CTL-036 | Lamp and laser hours | Running hours are shown with a limit and create a task. | `facility_equipment` | P2 | new |
| CTL-037 | Projector faults | Fault messages show hall, time and meaning. | `cinema_hw_bridge.php` | P2 | new |
| CTL-038 | Sound check | Staff record a sound check per hall and week. | `maintenance_tasks` | P3 | new |
| CTL-039 | Start check | A checklist per hall is completed before the first screening. | `maintenance_tasks` | P2 | new |
| CTL-040 | Temperature | The current temperature per hall is shown with the time of measurement. | `hall_sensors` | P2 | exists |
| CTL-041 | Air quality | CO2 values have three levels with symbol and text. | `co2_level()` | P2 | exists |
| CTL-042 | Sensor failure | A sensor without data for 15 minutes is marked. | `hall_sensors` | P2 | new |
| CTL-043 | Climate history | A chart shows the last 24 hours per hall. | `hall_sensors` | P3 | new |
| CTL-044 | Climate by occupancy | Ventilation is suggested from the number of sold seats. | CTL-041 | P4 | new |
| CTL-045 | Manual values marked | Values typed in by staff are stored apart from sensor values. | `override` | P1 | new |
| CTL-046 | Shift log | Staff write hand-over notes, newest first. | `shift_handovers` | P1 | exists |
| CTL-047 | Open points | A note can stay open until someone completes it. | CTL-046 | P2 | new |
| CTL-048 | Photo in the log | A photo can be added to a note. | CTL-046 | P3 | new |
| CTL-049 | Repair from control | A fault creates a maintenance task with hall and device. | `maintenance_tasks` | P1 | new |
| CTL-050 | Cleaning status | Cleaning staff mark a hall as ready; admission can start. | `signage_admission_state` | P1 | new |
| CTL-051 | Admission light | The door display changes when a hall is ready. | `signage_admission_state` | P2 | partial |
| CTL-052 | 3D glasses | The number handed out and returned is recorded per screening. | `screenings` | P3 | new |
| CTL-053 | VIP seats | Heating and seat position are controlled per hall. | `hw_send()` | P3 | partial |
| CTL-054 | Simulator overview | Each simulator shows its function, port and state. | `cinema_control_sim_matrix()` | P2 | exists |
| CTL-055 | Simulator hidden in production | Fault and load tests cannot be opened in production. | `app_mode.php` | P1 | new? |
| CTL-056 | Test scenarios | Each scenario describes what should happen and ends on its own. | `chaos_inject()` | P3 | partial |
| CTL-057 | Device adapter | New hardware is connected through one documented interface. | `cinema_hw_bridge.php` | P2 | partial |
| CTL-058 | Tablet layout | The overview works on a 10-inch tablet without side scrolling. | `cinema_control.css` | P2 | partial? |
| CTL-059 | Alarm by message | Serious faults are sent to the technician on duty. | `webhook_queue` | P2 | new |
| CTL-060 | Technical report | A monthly report lists faults, downtime and affected guests. | `audit_log` | P3 | new |
