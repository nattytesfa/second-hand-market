# Phase 3.3 — Chat Messaging & Reporting: Completion Report

## 1. Status

Phase 3.3 is complete.

The implementation adds buyer/seller conversations, a paginated inbox,
server-backed message polling, unread tracking, and reporting for listings,
users, and conversations. Phase 1, Phase 2, Phase 3.1, and Phase 3.2
functionality remains intact according to the full test suite.

No Phase 4 work was started. In particular, there is no admin report-review
screen, no report lifecycle management, and no realtime WebSocket/Reverb
integration.

## 2. Architecture

The feature follows the existing Laravel MVC structure and keeps all trust
decisions on the server:

- A `Conversation` belongs to one listing and one buyer, with the seller stored
  on the conversation for efficient inbox queries by either participant.
- A `Message` belongs to a conversation and a sender. Message bodies are stored
  as plain text and rendered through Blade escaping.
- A `Report` targets exactly one listing, user, or conversation through nullable
  target foreign keys.
- Chat pages are server-rendered Blade views. Polling returns JSON containing
  server-rendered message partial HTML, so message content is escaped by Blade
  rather than assembled from user input in JavaScript.
- No WebSockets, Reverb, push notifications, or email notifications are used.
  New messages are delivered by authenticated HTTP polling.
- Reporting enters a moderation queue only. Reports remain `pending`; review
  and resolution belong to Phase 4.

Primary flow:

1. A verified buyer opens a public listing and submits “Chat with seller.”
2. The server rejects unavailable listings and self-chat, derives the seller
   from the listing, and creates or reuses the conversation for that
   `(item_id, buyer_id)` pair.
3. Either participant opens the conversation, which marks received messages as
   read and renders recent history.
4. The browser polls only for messages newer than the last rendered message ID.
5. A participant can report the listing, the other user, or the conversation.

## 3. Conversation creation rules

Conversation start is handled by `ConversationController@start`.

- The route is protected by `auth` and `account.active`.
- The route additionally requires `phone.verified`, so an unverified buyer is
  sent to the existing OTP verification flow.
- The listing must pass `Item::scopePubliclyVisible()`: it must be active and
  its seller must be active.
- A user cannot start a conversation with their own listing.
- The buyer is always the authenticated user.
- The seller is always derived from `item.user_id`; the client cannot choose a
  seller.
- `Conversation::firstOrCreate()` is keyed by `(item_id, buyer_id)`.
- The database has a unique constraint on `(item_id, buyer_id)`. If two
  requests race, the controller catches the unique-constraint exception and
  reuses the conversation created by the winning request.
- Existing conversations are reused and redirect to the same conversation page.
- Unavailable, rejected, sold, or hidden listings return 404.

## 4. Messaging and polling

### Sending

- `MessageController@store` requires `auth`, `account.active`,
  `phone.verified`, and the `messages` rate limiter.
- `StoreMessageRequest` authorizes the sender through
  `ConversationPolicy::sendMessage`.
- The sender is taken only from `$request->user()`; `sender_id`,
  `conversation_id`, `read_at`, and `id` are prohibited request fields.
- The body is trimmed, stripped of HTML tags, normalized to `\n` line endings,
  stripped of control characters, required, and limited to 2,000 characters by
  default.
- Message creation and the conversation `last_message_at` update run inside a
  database transaction.

### Polling

- `GET /conversations/{conversation}/messages` is authenticated and authorized
  on every request by `ConversationPolicy::view`.
- The endpoint accepts an `after` message ID and returns only messages with a
  greater ID.
- The response includes each message ID plus escaped HTML rendered from
  `resources/views/conversations/partials/message.blade.php`.
- Polling also marks newly received messages as read for the current viewer.
- The client interval is configured as 4,000 ms in `config/chat.php`, with a
  client-side floor of 3,000 ms.
- `resources/js/conversation.js`:
  - guards against duplicate message IDs with a `Set`;
  - updates the last-seen ID after each response;
  - preserves the user’s scroll position unless they are already near the
    bottom;
  - shows a small connection notice on failed requests and retries on the next
    tick;
  - pauses while the document is hidden;
  - stops on `pagehide` and `beforeunload`;
  - does not use an external polling library.

## 5. Unread and read tracking

Read state is stored in `messages.read_at`.

- `read_at` is not mass assignable. Only server-side conversation methods may
  update it.
- `Message::scopeUnreadFor()` excludes the viewer’s own sent messages.
- `Conversation::unreadCountFor()` counts only messages received by the given
  participant.
- `Conversation::markReadFor()` updates only messages in that conversation whose
  sender is not the current user.
- Opening a conversation marks received messages as read.
- Polling marks only newly received messages as read.
- A sender’s own messages are never marked read by that sender.
- The inbox uses a `withCount` unread query scoped to the viewing participant.
- Inbox rows show the listing image and title, the other participant, the latest
  message preview, the latest activity time, and the unread count.
- Inbox rows are ordered by latest conversation activity, using
  `last_message_at` and falling back to `created_at`.
- The authenticated navigation shows an unread-message badge and an Inbox link.

## 6. Reporting

Reporting is handled by `ReportController` with three target-specific form
requests.

### Targets and reasons

- Listing reasons: `scam`, `incorrect_information`, `prohibited_item`,
  `misleading_price`, `other`.
- User reasons: `scam`, `harassment`, `impersonation`, `spam`, `other`.
- Conversation reasons: `harassment`, `spam`, `inappropriate_content`, `other`.

Reasons are validated against the allow-list for the specific target type, so a
listing reason cannot be submitted against a user or conversation.

### Rules

- Every report route requires `auth` and `account.active`.
- Listing reports require a publicly visible listing and reject the owner.
- User reports reject self-reporting.
- Conversation reports require the reporter to be a participant.
- The reporter is derived from the authenticated session and cannot be supplied
  by the browser.
- The target is derived from the route and cannot be changed by form fields.
- `reporter_id`, target IDs, and `status` are prohibited request fields.
- A description is optional and limited to 1,000 characters.
- Duplicate reports for the same reporter, target, and reason are collapsed with
  `firstOrCreate`. The user receives an “already submitted” message instead of
  creating another row.
- New reports always default to `status = pending`.
- Report status is not mass assignable.
- Target foreign keys use `nullOnDelete`, so deleting reported content does not
  silently delete the moderation record.

## 7. Database migrations

Created:

- `database/migrations/2026_12_03_120000_create_conversations_table.php`
  - `id`
  - `item_id` foreign key to `items`, cascade on delete
  - `buyer_id` foreign key to `users`, cascade on delete
  - `seller_id` foreign key to `users`, cascade on delete
  - nullable `last_message_at`
  - timestamps
  - unique `(item_id, buyer_id)`
  - indexes on `(buyer_id, last_message_at)`, `(seller_id, last_message_at)`,
    and `last_message_at`

- `database/migrations/2026_12_03_120100_create_messages_table.php`
  - `id`
  - `conversation_id` foreign key to `conversations`, cascade on delete
  - `sender_id` foreign key to `users`, cascade on delete
  - `body` text
  - nullable `read_at`
  - timestamps
  - indexes for conversation history, polling by ID, unread lookups, and sender
    lookups

- `database/migrations/2026_12_03_120200_create_reports_table.php`
  - `id`
  - `reporter_id` foreign key to `users`, cascade on delete
  - nullable `item_id`, `reported_user_id`, and `conversation_id` with
    `nullOnDelete`
  - `reason` string
  - nullable `description` text
  - `status` string, default `pending`
  - timestamps
  - indexes on status, reporter/status, and each target column

No existing table was dropped, recreated, or modified by these migrations.

## 8. Models, policies, requests, and configuration

### Models

- `App\Models\Conversation`
  - item, buyer, seller, messages, and latest-message relationships
  - participant scoping and checks
  - `otherParticipant()`
  - unread counting and received-message read marking
- `App\Models\Message`
  - conversation and sender relationships
  - `read_at` cast
  - `isRead()` and `scopeUnreadFor()`
- `App\Models\Report`
  - target/status constants
  - per-target reason allow-lists
  - reporter, item, reported user, and conversation relationships
  - default pending status

Updated relationships:

- `User`: `buyerConversations()`, `sellerConversations()`, `sentMessages()`,
  `reports()`
- `Item`: `conversations()`, `reports()`

Factories:

- `ConversationFactory`
- `MessageFactory`
- `ReportFactory`

### Policy

`App\Policies\ConversationPolicy` provides:

- `view()` — participant-only reading
- `sendMessage()` — participant plus verified phone
- `markRead()` — participant-only read tracking
- `report()` — participant-only conversation reporting

The policy is registered in `AppServiceProvider`.

### Form requests

- `App\Http\Requests\Chat\StoreMessageRequest`
- `App\Http\Requests\Reports\StoreItemReportRequest`
- `App\Http\Requests\Reports\StoreUserReportRequest`
- `App\Http\Requests\Reports\StoreConversationReportRequest`

### Configuration

`config/chat.php` contains:

- message maximum: 2,000 characters
- poll interval: 4,000 ms
- history limit: 100 messages
- inbox page size: 20
- preview length: 90 characters
- rate limits:
  - messages: 20/minute
  - conversation creation: 10/minute
  - reports: 10/minute
  - polling: 120/minute

Named rate limiters are registered in `AppServiceProvider` and scoped by
authenticated user ID, with an IP fallback.

## 9. Routes and controllers

All routes are inside the existing `auth` + `account.active` group.

| Method | URI | Name | Additional middleware |
| --- | --- | --- | --- |
| GET | `/inbox` | `conversations.index` | — |
| POST | `/items/{item}/chat` | `conversations.start` | `phone.verified`, `throttle:conversations` |
| GET | `/conversations/{conversation}` | `conversations.show` | — |
| GET | `/conversations/{conversation}/messages` | `conversations.messages.poll` | `throttle:chat-poll` |
| POST | `/conversations/{conversation}/messages` | `conversations.messages.store` | `phone.verified`, `throttle:messages` |
| POST | `/items/{item}/report` | `reports.item` | `throttle:reports` |
| POST | `/users/{user}/report` | `reports.user` | `throttle:reports` |
| POST | `/conversations/{conversation}/report` | `reports.conversation` | `throttle:reports` |

Route parameters use numeric constraints and Laravel route-model binding.

Controllers:

- `ConversationController`: inbox, start/reuse, show/read marking, polling.
- `MessageController`: authenticated message creation and
  `last_message_at` update.
- `ReportController`: listing, user, and conversation report submission with
  duplicate collapse.

## 10. Views, JavaScript, and localization

Created:

- `resources/views/conversations/index.blade.php`
  - responsive inbox
  - listing image, title, other participant, role, latest preview, activity
    time, unread badge
  - empty state and pagination
- `resources/views/conversations/show.blade.php`
  - responsive conversation layout
  - listing summary and participant panel
  - message history and composer
  - polling data attributes
  - conversation report form
- `resources/views/conversations/partials/message.blade.php`
  - distinct own/received message styling
  - sender name, timestamp, and sent/read state
- `resources/js/conversation.js`
  - polling, duplicate prevention, scroll handling, failure notice, and
    visibility-based pause/stop

Modified:

- `resources/views/items/show.blade.php`
  - chat action for authenticated buyers, login prompt for guests, and
    unavailable state for owners
  - listing report form
  - seller/user report form
- `resources/views/layouts/navigation.blade.php`
  - Inbox link and unread-message badge in desktop/mobile authenticated
    navigation
- `resources/views/layouts/public.blade.php`
  - Inbox link in the public header
- `resources/js/app.js`
  - imports `conversation.js`

Translations were added for every new chat and report string in:

- `lang/en/chat.php`
- `lang/am/chat.php`
- `lang/om/chat.php`
- `lang/en/reports.php`
- `lang/am/reports.php`
- `lang/om/reports.php`
- `lang/en/navigation.php`
- `lang/am/navigation.php`
- `lang/om/navigation.php`

## 11. Security controls

- Authentication on every chat and report route.
- Active-account enforcement on every chat and report route.
- Phone verification for starting conversations and sending messages.
- Server-derived buyer, seller, sender, and reporter identities.
- Policy authorization on conversation view, send, read, and report actions.
- Policy authorization repeated on every polling request.
- Participant-only conversation visibility and access.
- Public-listing checks before starting chat or reporting a listing.
- Self-chat and self-report prevention.
- Participant-only conversation reporting.
- Prohibited request fields for sender, conversation, target, reporter, read
  state, and status.
- CSRF protection on all forms.
- Server-side validation of message length, report reason, and description
  length.
- Named per-user rate limits for messages, conversations, reports, and polling.
- Blade escaping of message bodies and report fields.
- No mass-assignable `read_at` or report `status`.
- No database reset, drop, or truncation of existing tables.

## 12. Tests and results

New Phase 3.3 tests:

- `tests/Feature/Chat/ConversationTest.php` — 7 tests
- `tests/Feature/Chat/InboxTest.php` — 7 tests
- `tests/Feature/Chat/MessageTest.php` — 11 tests
- `tests/Feature/Reports/ReportTest.php` — 10 tests

Coverage includes:

- starting, reusing, and deduplicating conversations
- self-chat rejection
- unavailable listing rejection
- guest and unverified-user restrictions
- inbox ownership isolation for buyer and seller
- unread counts excluding sent messages
- read marking only for received messages
- participant-only conversation access
- message sending by both participants
- nonparticipant rejection
- empty and oversized message rejection
- sender forgery rejection
- message rate limiting
- polling only newer messages
- participant-only and guest polling rejection
- polling read tracking
- listing, user, and conversation reports
- self-report and own-listing report rejection
- unauthenticated reporting rejection
- unauthorized conversation reports
- duplicate report collapse
- per-target report reason validation
- Amharic and Afaan Oromo localization

Actual commands and results:

- `php artisan test tests/Feature/Chat tests/Feature/Reports`
  → **35 passed (152 assertions)**
- `php artisan test`
  → **217 passed (988 assertions)**
- `vendor/bin/pint --test <Phase 3.3 PHP files>`
  → **passed**
- `npm run build`
  → **passed**
- `php artisan view:cache`
  → **passed**
- `php artisan route:list --name=conversations`
  → 5 routes registered
- `php artisan route:list --name=reports`
  → 3 routes registered

The full suite confirms that Phase 1, Phase 2, Phase 3.1, and Phase 3.2
functionality has not regressed.

## 13. Files created

- `app/Http/Controllers/ConversationController.php`
- `app/Http/Controllers/MessageController.php`
- `app/Http/Controllers/ReportController.php`
- `app/Http/Requests/Chat/StoreMessageRequest.php`
- `app/Http/Requests/Reports/StoreItemReportRequest.php`
- `app/Http/Requests/Reports/StoreUserReportRequest.php`
- `app/Http/Requests/Reports/StoreConversationReportRequest.php`
- `app/Models/Conversation.php`
- `app/Models/Message.php`
- `app/Models/Report.php`
- `app/Policies/ConversationPolicy.php`
- `config/chat.php`
- `database/factories/ConversationFactory.php`
- `database/factories/MessageFactory.php`
- `database/factories/ReportFactory.php`
- `database/migrations/2026_12_03_120000_create_conversations_table.php`
- `database/migrations/2026_12_03_120100_create_messages_table.php`
- `database/migrations/2026_12_03_120200_create_reports_table.php`
- `lang/en/chat.php`
- `lang/am/chat.php`
- `lang/om/chat.php`
- `lang/en/reports.php`
- `lang/am/reports.php`
- `lang/om/reports.php`
- `resources/views/conversations/index.blade.php`
- `resources/views/conversations/show.blade.php`
- `resources/views/conversations/partials/message.blade.php`
- `resources/js/conversation.js`
- `tests/Feature/Chat/ConversationTest.php`
- `tests/Feature/Chat/InboxTest.php`
- `tests/Feature/Chat/MessageTest.php`
- `tests/Feature/Reports/ReportTest.php`
- `PHASE_3_3_COMPLETION_REPORT.md`

## 14. Files modified

- `app/Http/Controllers/PublicItemController.php`
- `app/Models/User.php`
- `app/Models/Item.php`
- `app/Providers/AppServiceProvider.php`
- `routes/web.php`
- `resources/views/items/show.blade.php`
- `resources/views/layouts/navigation.blade.php`
- `resources/views/layouts/public.blade.php`
- `resources/js/app.js`
- `lang/en/navigation.php`
- `lang/am/navigation.php`
- `lang/om/navigation.php`

## 15. Known issues and boundaries

- No functional blockers are known.
- Polling is intentionally simple HTTP polling, not realtime WebSockets. This
  matches the Phase 3.3 scope and the 3–5 second refresh requirement.
- Reports remain pending. Admin review, report filtering, status transitions,
  and moderation actions are deliberately not included in Phase 3.3.
- Duplicate report suppression is application-level (`firstOrCreate`) and is
  covered by tests. It does not add a database unique index because the target
  columns are nullable and exactly one target column is used per report.
- Polling JavaScript is exercised indirectly through endpoint tests; the project
  has no browser end-to-end test suite.
- A repository-wide `vendor/bin/pint --test` reports pre-existing style issues
  in unrelated auth/test files. Targeted Pint checks for all Phase 3.3 files
  pass.
- Phase 4 has not been started.

## 16. Phase 3 completion checklist

- [x] Phase 3.1 marketplace browsing, filters, item cards, public listing page,
      and similar listings remain working.
- [x] Phase 3.2 favorites, favorites page, card/detail actions, navigation
      links, and favorite counts remain working.
- [x] Conversations can be started by active, phone-verified buyers on public
      listings.
- [x] Self-chat, unavailable listings, duplicate conversations, and unauthorized
      access are prevented.
- [x] Both buyer and seller can read and send messages in the same conversation.
- [x] Messages are validated, rate-limited, and attributed to the authenticated
      sender only.
- [x] Inbox shows listing image/title, other participant, latest preview,
      activity time, and unread count, sorted by latest activity.
- [x] Conversation page is responsive, localized, and visually distinguishes own
      and received messages.
- [x] Polling fetches only newer messages every 4 seconds, avoids duplicates,
      handles failures, pauses when hidden, and authorizes every request.
- [x] Read tracking marks only received messages and never the viewer’s own
      messages.
- [x] Listings, users, and conversations can be reported with target-specific
      reasons.
- [x] Self-reporting, unauthorized conversation reporting, invalid target fields,
      and duplicate reports are prevented.
- [x] Report status remains pending and cannot be set from the browser.
- [x] Migrations, models, factories, policies, form requests, routes,
      controllers, views, JavaScript, and translations are in place.
- [x] English, Amharic, and Afaan Oromo translations resolve for chat and
      reporting.
- [x] Phase 3.3 test suite passes: **35 passed (152 assertions)**.
- [x] Full application test suite passes: **217 passed (988 assertions)**.
- [x] Production asset build and Blade view cache succeed.
- [x] No Phase 4 admin report-review functionality was added.

**Phase 3 is complete. Do not begin Phase 4 without explicit instruction.**
