# Phase 2.3 — Listing Approval & Public Item Pages: Completion Report

## 0. Inspection before implementation

Phase 1, 2.1, and 2.2 were inspected before changing anything. The existing
authentication, phone verification, account-status middleware, roles/policies,
marketplace migrations/models, listing CRUD, image upload/removal, localization,
and tests were preserved. No database data was reset or destroyed and no
existing migration was modified.

Existing building blocks reused:

- Roles/status constants on `App\Models\User` (`user`, `admin`, `superadmin`;
  `active`, `suspended`, `banned`).
- Existing `admin` / `superadmin` middleware and `account.active` middleware.
- Existing `ItemStatus` enum (`pending`, `active`, `rejected`, `sold`).
- Existing `items.status`, `items.rejection_reason`, and `items.views` columns.
- Existing `ItemPolicy` ownership/phone-verification rules.
- Existing tri-lingual `lang/{en,am,om}` localization structure.

## 1. Moderation workflow implemented

The complete flow is now supported:

1. A seller creates a listing; it is forced to `pending` server-side.
2. Pending listings appear only in the admin moderation queue.
3. An admin or superadmin opens the review page and approves or rejects.
4. Approval sets `active` and clears any old rejection reason.
5. Rejection sets `rejected` and stores the required reason.
6. The seller sees the reason on the owner listing page.
7. The seller edits and resubmits; the listing returns to `pending` and the
   reason is cleared.
8. Substantive edits to an `active` listing return it to `pending` (existing
   Phase 2.2 behavior, preserved).
9. The owner can mark a `pending`/`active` listing as `sold`.
10. Sold, pending, and rejected listings are not publicly accessible.

Additional moderation safeguards:

- Only `admin` and `superadmin` roles can access moderation routes.
- An administrator cannot approve or reject their own listing; another
  administrator must review it.
- Approval/rejection is only allowed while the listing is `pending`.
- Rejection reasons are required, validated server-side, and limited to 1000
  characters.

## 2. Public item pages implemented

- New public route: `GET /items/{item}/{slug?}` (`items.show`).
- Public page includes:
  - Title, description, ETB price, negotiable/fixed-price indicator.
  - Condition, parent category, subcategory, Adama area.
  - Reason for selling, purchase year (when present).
  - Category-specific attributes (when present).
  - Alpine.js image gallery with primary image first and thumbnail switching.
  - Seller name, avatar (or initial fallback), and phone-verification indicator.
  - Publication date and view count.
  - Safety/contact guidance.
- Responsive layout built with the existing Blade + Alpine.js + Tailwind stack.
- A new guest-capable `x-public-layout` was added because the existing
  `x-app-layout` assumes an authenticated user.
- All new labels are translated in English, Amharic, and Afaan Oromo.
- Active listings owned by the current user show a “View public page” link on
  the owner listing page.

## 3. Admin permissions

- Moderation routes are protected by `auth`, `account.active`, and `admin`.
- `admin` middleware admits both `admin` and `superadmin`; guest users are sent
  to login, inactive users are logged out, and other roles receive `403`.
- `ItemPolicy` adds:
  - `moderateAny` — active account + admin/superadmin role.
  - `review` — read-only moderation access.
  - `approve` — reviewer, non-owner, listing still `pending`.
  - `reject` — reviewer, non-owner, listing still `pending`.
- Rejection requests are additionally authorized in `RejectItemRequest`.
- Controllers call `$this->authorize(...)` so policy checks hold even if routes
  are later changed.

## 4. Listing visibility rules

A listing is publicly visible only when all of the following are true:

- `status === active`.
- The seller account status is `active`.

Therefore:

- `pending` and `rejected` listings return `404`.
- `sold` listings return `404`.
- Listings from suspended or banned sellers return `404`.
- `is_featured` has no effect on visibility; a featured but unapproved listing
  remains hidden.
- Deleted listings return `404`.
- The existing owner-only `listings.show` page remains available to the owner
  for pending, rejected, active, and sold listings.

## 5. View counter implementation

- `App\Services\ItemViewCounter` performs the increment.
- Only the public detail page increments views, and only after the visibility
  check succeeds.
- The update is an atomic SQL increment:
  `UPDATE items SET views = views + 1 ...`.
- Request query/body input is never used, so browsers cannot set view counts.
- Views are deduplicated per session with a configurable 30-minute window:
  `config/marketplace.php` → `views.dedupe_minutes`.
- Hidden, rejected, sold, or deleted listings never increment views.

## 6. Files created and modified

### Created for Phase 2.3

| Area | Files |
| --- | --- |
| Admin controller | `app/Http/Controllers/Admin/ListingModerationController.php` |
| Public controller | `app/Http/Controllers/PublicItemController.php` |
| Form request | `app/Http/Requests/Listings/RejectItemRequest.php` |
| Service | `app/Services/ItemViewCounter.php` |
| View component | `app/View/Components/PublicLayout.php` |
| Public layout | `resources/views/layouts/public.blade.php` |
| Public item page | `resources/views/items/show.blade.php` |
| Admin views | `resources/views/admin/listings/pending.blade.php`, `resources/views/admin/listings/show.blade.php` |
| Translations | `lang/{en,am,om}/moderation.php` |
| Tests | `tests/Feature/Marketplace/ListingModerationTest.php`, `tests/Feature/Marketplace/PublicItemPageTest.php` |
| Report | `PHASE_2_3_COMPLETION_REPORT.md` |

### Modified

| File | Change |
| --- | --- |
| `app/Models/Item.php` | Added `publiclyVisible` scope, `isPubliclyVisible()`, `publicSlug()`, `approve()`, `reject()`. |
| `app/Policies/ItemPolicy.php` | Added `moderateAny`, `review`, `approve`, `reject` abilities. |
| `config/marketplace.php` | Added `views.dedupe_minutes`. |
| `routes/web.php` | Added public item route and admin moderation route group. |
| `resources/views/layouts/navigation.blade.php` | Added moderation link for admins/superadmins. |
| `resources/views/listings/show.blade.php` | Added “View public page” link for active listings. |
| `lang/{en,am,om}/listings.php` | Added seller/published/views/featured and public-page strings. |
| `lang/{en,am,om}/navigation.php` | Added moderation navigation label. |

## 7. Database changes

No new migration or schema change was required.

The existing `items` table already contains `status`, `rejection_reason`,
`is_featured`, `featured_until`, and `views`. Phase 2.3 uses those columns.
Readable URLs use the listing ID as the route key plus a decorative title slug;
the slug is generated at runtime and is not persisted, so no slug backfill or
unique constraint was needed.

No database data was reset or destroyed.

## 8. Tests executed and actual results

New tests:

```text
php artisan test tests/Feature/Marketplace/ListingModerationTest.php \
                 tests/Feature/Marketplace/PublicItemPageTest.php
Tests:    19 passed (88 assertions)
```

Marketplace suite:

```text
php artisan test tests/Feature/Marketplace
Tests:    64 passed (275 assertions)
```

Full suite (run serially against the shared MySQL test database):

```text
php artisan test
Tests:    148 passed (633 assertions)
```

Formatting:

```text
./vendor/bin/pint --test <phase 2.3 paths>
{"tool":"pint","result":"passed"}
```

Routes:

```text
php artisan route:list --except-vendor
Showing [34] routes
```

Coverage of the requested cases:

- Admin and superadmin can view the pending queue.
- Normal users and guests cannot access moderation pages/actions.
- Admin can approve and reject pending listings.
- Rejection without a reason fails validation and leaves the listing pending.
- Admins cannot approve or reject their own listings.
- Sellers cannot approve their own listing or edit another seller's listing.
- Sellers see the rejection reason and can resubmit; resubmission returns to
  `pending` and clears the reason.
- Pending, rejected, sold, and featured-but-unapproved listings are hidden.
- Listings from suspended/banned sellers are hidden.
- Active listings render title, description, price, negotiability, condition,
  category/subcategory, area, reason, purchase year, seller, phone-verification
  indicator, publication date, and images.
- View counter increments once per session window and ignores `?views=` input.
- Hidden listings do not increment views.
- Canonical slug redirects and SEO title/description/canonical metadata work.
- English, Amharic, and Afaan Oromo rendering works.

## 9. Security and authorization checks

- All moderation routes require `auth`, `account.active`, and `admin`.
- Policy checks enforce admin/superadmin access and block self-moderation.
- Rejection is validated by a dedicated FormRequest and authorized twice
  (FormRequest + controller).
- All state-changing forms use PATCH with CSRF protection.
- Privileged listing fields (`status`, `is_featured`, `featured_until`,
  `rejection_reason`, `views`, `user_id`) remain non-fillable and prohibited by
  listing validation.
- Public pages never trust route/query input for status; hidden listings are
  checked server-side and return `404`.
- View counts are updated server-side with an atomic SQL increment and cannot be
  set from request input.
- Blade output escaping protects titles, descriptions, rejection reasons, and
  seller names from XSS.
- Ownership is always derived from the authenticated user, never from submitted
  data.
- Public pages expose only the seller name, avatar, and verification indicator;
  the seller's phone number is not published.

## 10. Known issues and incomplete work

1. No public browse/search/category listing page exists yet; public item pages
   are reachable by direct/canonical URL and from the owner's active listing
   page. Browsing belongs to Phase 3.
2. No admin dashboard, statistics, user management UI, or moderation history is
   included; those belong to Phase 4.
3. No notification (SMS/in-app/email) is sent when a listing is approved or
   rejected.
4. View deduplication is session-based. A user opening the item in a new
   session/browser can count another view after the window expires.
5. The environment still lacks GD/Imagick, so the Phase 2.2 passthrough image
   processor is used locally instead of Intervention resizing.
6. Area seeder data remains `[SAMPLE]` placeholder data from Phase 2.1.
7. All Phase 2 work remains uncommitted in the working tree.
8. Moderation UI is intentionally basic; no bulk actions or audit trail.

## 11. Phase 2 completion checklist

### Phase 2.1 — Database foundation

- [x] `categories` table with tri-lingual names, parent/child hierarchy, active flag.
- [x] `areas` table with tri-lingual names, hierarchy, type, active flag.
- [x] `items` table with owner, category, area, pricing, condition, attributes, moderation, featured, and view fields.
- [x] `item_images` table with listing relationship and primary flag.
- [x] Eloquent models and relationships (`User`, `Category`, `Area`, `Item`, `ItemImage`).
- [x] Factories, seeders, and Phase 2.1 relationship tests.

### Phase 2.2 — Listing creation and management

- [x] Verified, active users can create listings.
- [x] New listings are forced to `pending` and non-featured.
- [x] Owner listing index, detail, edit, delete, and mark-as-sold.
- [x] Category/subcategory cascade and category-specific attributes.
- [x] Adama area, ETB price, negotiable flag, condition, reason, purchase year.
- [x] Multi-image upload, primary selection, add/remove images, last-image protection.
- [x] Rejected resubmission and active-listing reapproval behavior.
- [x] Ownership and mass-assignment protections.
- [x] Listing UI localized in English, Amharic, and Afaan Oromo.

### Phase 2.3 — Approval and public item pages

- [x] `pending` / `active` / `rejected` / `sold` workflow enforced.
- [x] Admin pending queue and listing review page.
- [x] Admin/superadmin approve and reject actions with required rejection reason.
- [x] Self-approval blocked; only authorized admins/superadmins can moderate.
- [x] Seller sees rejection reason and can correct/resubmit.
- [x] Pending, rejected, sold, featured-unapproved, and inactive-seller listings hidden.
- [x] Responsive public item detail page with gallery, seller, and full item details.
- [x] Public visibility rules and 404 handling for unavailable items.
- [x] Session-deduplicated, atomic view counter.
- [x] Readable canonical item URLs with title slugs.
- [x] Basic SEO title, description, canonical, and Open Graph metadata.
- [x] English, Amharic, and Afaan Oromo public/admin strings.
- [x] Authorization, visibility, view-counter, and localization tests.
- [x] Full existing suite still passes (Phase 1, 2.1, and 2.2 intact).

Phase 2.3 is complete. Phase 3 has not been started.
