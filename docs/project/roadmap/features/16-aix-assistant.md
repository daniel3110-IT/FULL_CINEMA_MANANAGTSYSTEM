# AIX: Assistant, Knowledge Base, AI Functions

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.
No function in this list changes prices, bookings or staff data without a person confirming it.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| AIX-001 | Chat for guests | Guests ask about programme, prices and the cinema. | `chat_send` | P2 | exists |
| AIX-002 | AI notice | The chat says at the start that an automatic system answers. | `chat.js` | P1 | new? |
| AIX-003 | Fixed answers first | Common questions are answered without a model. | `chat_intelligence.php` | P1 | exists |
| AIX-004 | Sources | Answers show the article they come from. | `rag_kontext_mit_quellen()` | P1 | exists |
| AIX-005 | No answer | Without a source the chat says so and offers contact. | AIX-004 | P1 | new |
| AIX-006 | Contact a person | A request with name and e-mail reaches the team. | `chat_kontakt` | P1 | exists |
| AIX-007 | Programme for other days | The chat knows the next 7 days, not only today. | `chat_endpoint.php` | P2 | partial |
| AIX-008 | Current prices | Prices come from the database, never from the model. | `pricing_rules` | P1 | new |
| AIX-009 | Link to booking | The chat opens the right screening for booking. | AIX-007 | P2 | partial |
| AIX-010 | Screening cards | Results appear as cards with time and hall. | AIX-009 | P2 | new |
| AIX-011 | Answer in the page language | The answer uses the language of the page. | `chat_endpoint.php` | P1 | exists |
| AIX-012 | Errors in both languages | Error messages follow the page language. Today they are German. | `chat_endpoint.php` | P2 | partial |
| AIX-013 | Word by word | Long answers appear while they are created. | `ai_client.php` | P3 | new |
| AIX-014 | Stop an answer | The guest can stop a running answer. | AIX-013 | P3 | new |
| AIX-015 | Rate an answer | Guests mark an answer as helpful or not. | `chat_messages` | P2 | new |
| AIX-016 | Delete the chat | Guests delete their conversation. | `chat_messages` | P1 | new |
| AIX-017 | Storage period | Conversations are deleted after a set number of days. | AIX-016 | P1 | new |
| AIX-018 | No personal data to the model | Names, e-mails and numbers are removed before sending. | `ki_chat()` | P1 | new |
| AIX-019 | Attack texts | Texts that try to change the rules have no effect. A test set proves it. | `chat_endpoint.php` | P1 | new |
| AIX-020 | Chat and keyboard | The chat works with keyboard and screen reader. | `chat.js` | P1 | partial? |
| AIX-021 | Chat button position | The button never covers booking controls. | `chat.js` | P2 | partial? |
| AIX-022 | Limit per visitor | Too many messages are paused with a friendly note. | `api_access_logs` | P1 | exists |
| AIX-023 | Articles | Staff create and change articles in both languages. | `admin_knowledge` | P1 | exists |
| AIX-024 | Article visibility | Articles are public or only for staff. | `rag_sichtbarkeit_erlaubt()` | P1 | exists |
| AIX-025 | Cache respects rights | Stored search results are kept apart by role. Today the stored key contains no role. | `rag.php` | P1 | partial |
| AIX-026 | Article check date | Articles not checked for 6 months are listed. | `wiki_articles.updated_at` | P2 | new |
| AIX-027 | Missing articles | Questions without an answer are collected as a list. | AIX-005 | P2 | new |
| AIX-028 | Article history | Older versions can be restored. | `wiki_articles` | P3 | new |
| AIX-029 | Index status | The page shows which articles need a new index. | `ai_chunks` | P2 | partial? |
| AIX-030 | Index in the background | Indexing continues when the page is closed. | AIX-029 | P3 | new |
| AIX-031 | Word and meaning search | Both search types are combined. | `rag_suche()` | P2 | partial |
| AIX-032 | Search without AI | The knowledge base can be searched when AI is off. | `wiki_articles` | P1 | new? |
| AIX-033 | Test questions | 50 questions with expected answers are checked before each change. | `concierge_eval_set.json` | P1 | partial |
| AIX-034 | Staff assistant | Staff ask about instructions and numbers they may see. | `admin_ai_chat` | P2 | exists |
| AIX-035 | Rights in the assistant | The assistant uses only data the person may open. | AIX-034 | P1 | partial? |
| AIX-036 | Numbers with a link | Each number links to the report it comes from. | AIX-034 | P2 | new |
| AIX-037 | Proposal, then confirm | Changes are shown as a proposal and need a click. | AIX-034 | P1 | new |
| AIX-038 | Daily summary | The manager gets a short summary of the last day with sources. | FIN-027 | P3 | new |
| AIX-039 | Text help: films | The system drafts a film text; staff approve it. | `films.description` | P2 | new |
| AIX-040 | Text help: translation | Missing English texts are drafted and marked as unchecked. | PRG-004 | P2 | new |
| AIX-041 | Text help: marketing | Drafts for posts and e-mails keep to length and tone. | MKT-039 | P3 | new |
| AIX-042 | Reply drafts | Contact requests get a draft reply. | WEB-050 | P3 | new |
| AIX-043 | Sort requests | Requests are assigned to a topic; staff can correct it. | WEB-050 | P3 | new |
| AIX-044 | Review check | Offensive reviews are marked for a person to decide. | WEB-051 | P3 | new |
| AIX-045 | Picture descriptions | Alternative texts are drafted and checked by staff. | ACC-011 | P2 | new |
| AIX-046 | Visitor forecast | Expected guests are shown with a range and the reasons. | `reservations` | P3 | new |
| AIX-047 | Forecast check | Forecast and result are compared every week. | AIX-046 | P3 | new |
| AIX-048 | Price suggestions | Suggestions need approval and stay within fixed limits. | PRG-058 | P4 | new |
| AIX-049 | Unusual entries | Unusual discounts or voids are listed for review. | POS-048 | P3 | new |
| AIX-050 | Film suggestions | Suggestions work without profile data if the guest wishes. | MEM-052 | P3 | partial |
| AIX-051 | Model choice | Administrators choose the model per task. | `admin_ai` | P2 | partial |
| AIX-052 | Local model first | Tasks with personal data use only the local model. | ADR-Rev84-05 | P1 | partial |
| AIX-053 | Second model | If one model fails, another or a fixed text is used. | `llm_bridge.php` | P2 | partial? |
| AIX-054 | Cost limit | A monthly limit stops paid requests. | `ai_logs` | P1 | partial? |
| AIX-055 | Use and cost | Use is shown per task, model and day. | `ai_logs` | P2 | partial |
| AIX-056 | AI register | A list names each AI function, purpose, data and person in charge. | new | P1 | new |
| AIX-057 | Generated pictures marked | Generated pictures store model, prompt and date. | MKT-053 | P1 | partial |
| AIX-058 | Voice input | Guests speak their question if they agree. | AIX-001 | P4 | new |
| AIX-059 | Kiosk help | The kiosk answers questions about the order. | POS-051 | P4 | new |
| AIX-060 | Switch off everything | One switch ends all AI functions; the site keeps working. | `ki_aktiv` | P1 | exists |
