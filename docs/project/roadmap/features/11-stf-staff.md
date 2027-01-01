# STF: Staff, Shifts, Time Tracking, Leave

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point. Labour law and works council points need legal advice.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| STF-001 | Staff list with pages | The list loads 25 people at a time. The audit counted 3,506 input fields on one page. | `admin_employees` | P1 | new |
| STF-002 | Staff search | Staff are found by name, number, department or role. | STF-001 | P1 | partial? |
| STF-003 | Detail page | One person opens on a separate page with tabs. | `employee_profile` | P1 | partial |
| STF-004 | One source for staff data | It is fixed which data comes from LDAP and which from the database. | `employees` | P1 | new |
| STF-005 | Sensitive data | Tax and social security numbers are visible only with a separate right. | `employees.tax_id` | P1 | new? |
| STF-006 | Access log | Opening sensitive data is logged. | `audit_log` | P2 | new |
| STF-007 | Emergency contact | Managers on duty can open the emergency contact quickly. | `emergency_contacts` | P2 | partial |
| STF-008 | Joining | A checklist covers account, role, training and uniform. | `employees` | P2 | new |
| STF-009 | Leaving | On the last day accounts are blocked and equipment is listed. | `termination_date` | P1 | new |
| STF-010 | Departments | Departments have a name in both languages and a manager. | `departments` | P2 | partial |
| STF-011 | Qualifications | Training such as projection or first aid is stored with an end date. | `employees` | P1 | new |
| STF-012 | Expiry notice | Qualifications ending within 60 days are listed. | STF-011 | P2 | new |
| STF-013 | Minors | Working time rules for young staff are checked when planning. | `members.date_of_birth` | P1 | new |
| STF-014 | Weekly shift plan | The plan shows people and days in one table. | `shifts` | P1 | partial |
| STF-015 | Visible shifts | Existing shifts appear without opening a collapsed card. | `admin_shifts` | P1 | partial |
| STF-016 | Create a shift | A shift has person, role, area, start, end and break. | `shifts` | P1 | partial |
| STF-017 | Shift templates | Common shifts are added with one click. | STF-016 | P2 | new |
| STF-018 | Copy a week | A week is copied, and conflicts are listed. | STF-014 | P2 | new |
| STF-019 | Availability | Staff enter when they can work; the plan shows conflicts. | `employee_availability` | P1 | partial |
| STF-020 | Double shift | One person cannot have two shifts at the same time. | `shifts` | P1 | new? |
| STF-021 | Rest time | Less than 11 hours between shifts gives a warning. | STF-020 | P1 | new |
| STF-022 | Weekly hours | The plan shows planned and agreed hours per person. | `weekly_hours` | P1 | new |
| STF-023 | Required staff | The need per area is estimated from sold tickets. | `reservations` | P3 | new |
| STF-024 | Uncovered shifts | Open shifts are marked and can be offered. | STF-014 | P2 | new |
| STF-025 | Take a shift | Staff apply for an open shift; a manager confirms. | STF-024 | P2 | new |
| STF-026 | Swap shifts | Two people agree on a swap; a manager confirms. | STF-014 | P2 | new |
| STF-027 | Publish the plan | Staff see only published plans and are informed of changes. | STF-014 | P1 | new |
| STF-028 | My shifts | Staff see their next shifts first when they sign in. | `my_account` | P1 | partial |
| STF-029 | Shifts as calendar | Staff subscribe to their own shifts. | STF-028 | P3 | new |
| STF-030 | Print the plan | The weekly plan fits on one page. | STF-014 | P2 | new |
| STF-031 | Plan costs | Managers see expected wage costs per week. | `salary_band` | P3 | new |
| STF-032 | Clock in and out | Staff start and end their working time. | `time_entries` | P1 | exists |
| STF-033 | Breaks | Breaks are started and ended and deducted. | `time_breaks` | P1 | exists |
| STF-034 | Missing break | Clocking out always works and marks a missing break. Today it is refused, so the time keeps running. | `time_tracking_clock_out()` | P1 | partial |
| STF-035 | Forgotten clock-out | An entry open for more than 12 hours is reported. | `time_entries` | P1 | new |
| STF-036 | Correct a time | Staff request a correction; old and new value stay visible. | `time_entries` | P1 | new |
| STF-037 | Clock in at the terminal | Staff use a PIN at a shared terminal. | POS-018 | P2 | new |
| STF-038 | Planned and actual | The report compares shift and working time. | `shifts` | P2 | new |
| STF-039 | Hours account | Plus and minus hours are carried over each month. | `time_entries` | P2 | new |
| STF-040 | Supplements | Night, Sunday and holiday hours are counted separately. | `payroll_rules.php` | P2 | partial? |
| STF-041 | Monthly closing | A month is checked and then locked. | STF-036 | P1 | new |
| STF-042 | Export for payroll | Hours are exported as CSV and in the format of the payroll office. | `accounting_timelog_export.php` | P1 | partial |
| STF-043 | Entry limit | Lists and exports contain all entries of the period. Today the accounting page stops at 300. | `admin_accounting.php` | P1 | partial |
| STF-044 | Cost centres | Time is assigned to cinema, restaurant or bar. | `cost_center` | P2 | exists |
| STF-045 | Request leave | Staff request leave and see the status. | `leave_requests` | P1 | exists |
| STF-046 | Leave balance | Remaining days are shown before the request. | `leave_requests` | P1 | new |
| STF-047 | Approve leave | The manager sees who else is away. | `leave_requests` | P1 | partial? |
| STF-048 | Leave in the plan | Approved leave blocks shifts. | STF-014 | P1 | new |
| STF-049 | Report sickness | Staff report sickness by phone page; the shift becomes open. | `leave_requests.type` | P1 | partial? |
| STF-050 | Absence calendar | Managers see absences per department without the reason. | STF-047 | P2 | new |
| STF-051 | Staff notices | Notices are published for departments, with confirmation of reading. | `news` | P2 | new |
| STF-052 | Work instructions | Instructions are found by area and search. | `wiki_articles` | P2 | partial |
| STF-053 | Yearly training | Safety training is recorded with date and signature. | STF-011 | P1 | new |
| STF-054 | Daily briefing | A page shows events, large groups and special guests of the day. | `screenings` | P2 | new |
| STF-055 | Staff benefits | Staff see their discounts and rules. | `mitarbeiter_rabatt_prozent` | P3 | exists |
| STF-056 | Uniform and keys | Issued items are recorded and returned. | STF-009 | P3 | new |
| STF-057 | Feedback talks | Dates and agreements are stored with limited access. | STF-005 | P4 | new |
| STF-058 | Suggestions | Staff send ideas, also without a name. | new | P4 | new |
| STF-059 | Document access | Staff open their own payslips safely. | `nextcloud` | P3 | new |
| STF-060 | Staff report | Hours, absence and open shifts are shown per month without single names. | STF-038 | P3 | new |
