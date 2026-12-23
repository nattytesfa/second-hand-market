# Phase 4 — Admin Dashboard & Marketplace Management: Completion Report

## 1. Status

Phase 4 is complete.

The implementation adds an Admin/Superadmin dashboard, user management, full
listing management, report review and moderation actions, an editable
marketplace settings screen for featured-listing pricing and duration, and
superadmin-only role assignment between `user` and `admin`. Phase 1, Phase 2,
and Phase 3 functionality remains intact according to the full test suite.

No Phase 5 work was started. There is no payment integration, featured-listing
purchase flow, audit log, or realtime moderation feature in this phase.

## 2. Architecture

The feature follows the existing Laravel MVC structure:

- Admin routes live under `/admin` and use the existing `auth`,
  `account.active`, and `admin` middleware.
- Every controller action additionally checks a policy ability. Form Requests
  perform the same authorization for routes that validate input, so browser
  requests cannot bypass policies.
- User accounts keep the existing `user`, `admin`, and `superadmin` roles.
  Superadmins inherit admin access; admins do not inherit superadmin access.
- Reports extend the existing Phase 3.3 moderation queue. A report may target a
  listing, user, or conversation.
- Featured-listing settings are stored in a singleton
  `marketplace_settings` row. Configured defaults keep the screen usable before
  the first save.
- The public marketplace visibility rules are unchanged: only active listings
  from active sellers are public.
- No new package or architecture layer was introduced.

## 3. Routes

All routes are registered inside:

```php
Route::middleware(['auth', 'account.active', 'admin'])
    ->prefix('admin')
    ->name('admin.');
```

| Method | URI | Name | Policy ability |
| --- | --- | --- | --- |
| GET | `/admin` | `admin.dashboard` | `viewAdminDashboard` |
| GET | `/admin/users` | `admin.users.index` | `viewAny` |
| GET | `/admin/users/{user}` | `admin.users.show` | `view` |
| PATCH | `/admin/users/{user}/status` | `admin.users.status` | `manageStatus` |
| PATCH | `/admin/users/{user}/role` | `admin.users.role` | `updateRole` |
| GET | `/admin/listings` | `admin.listings.index` | `moderateAny` |
| GET | `/admin/listings/pending` | `admin.listings.pending` | `moderateAny` |
| GET | `/admin/listings/{item}` | `admin.listings.show` | `review` |
| PATCH | `/admin/listings/{item}/approve` | `admin.listings.approve` | `approve` |
| PATCH | `/admin/listings/{item}/reject` | `admin.listings.reject` | `reject` |
| DELETE | `/admin/listings/{item}` | `admin.listings.destroy` | `remove` |
| GET | `/admin/reports` | `admin.reports.index` | `viewAny` |
| GET | `/admin/reports/{report}` | `admin.reports.show` | `view` |
| PATCH | `/admin/reports/{report}/status` | `admin.reports.status` | `updateStatus` |
| GET | `/admin/settings` | `admin.settings.edit` | `manageSettings` |
| PATCH | `/admin/settings` | `admin.settings.update` | `manageSettings` |

`/admin/listings/pending` is registered before the `{item}` binding, and all
route parameters use numeric constraints.

The existing `/dashboard` route and the Phase 3 moderation queue URL are
preserved.

## 4. Dashboard

`App\Http\Controllers\Admin\DashboardController` provides:

- Total, active, suspended, and banned user counts.
- Total, pending, active, and sold listing counts.
- Pending report count.
- Five most recent users, listings, and reports.
- Clickable stat cards that link to the corresponding filtered admin screen.

Aggregates use direct `COUNT`/conditional `SUM` queries rather than loading
models. Recent activity uses eager loading to avoid N+1 queries.

## 5. User management

`App\Http\Controllers\Admin\UserManagementController` provides listing,
searching, filtering, viewing, and status changes.

- Search matches name or canonical phone number with escaped `LIKE` queries.
- Filters support role and account status.
- Results paginate at 20 per page and preserve query strings.
- The detail page shows account status, role, verification, listing, favorite,
  conversation, submitted-report, and report-against counts, plus recent
  listings and reports.
- Status actions support suspend, reactivate, and ban.
- Account status is not mass assignable; changes use `forceFill`.
- Invalid statuses are rejected by `UpdateUserStatusRequest`.
- Superadmins can promote a regular user to `admin` or demote an admin back to
  `user` from the user detail page.
- The role selector only offers `user` and `admin`. The `superadmin` role can
  never be assigned through the UI; it remains seeder-managed.
- Role changes use `forceFill` because `role` is intentionally not mass
  assignable. `UpdateUserRoleRequest` validates the submitted role and
  `UserPolicy::updateRole` enforces the hierarchy.

Authorization hierarchy:

| Actor | Regular user | Admin | Superadmin | Self |
| --- | --- | --- | --- | --- |
| Admin | Change status | Denied | Denied | Denied |
| Superadmin | Change status, change role | Change status, change role | Denied | Denied |

Admins and superadmins may view the user directory and account pages, but the
stricter `manageStatus` and `updateRole` abilities control all modifications.
Role assignment is superadmin-only and is denied for the acting user's own
account and for every superadmin target. The existing `manageAccount` ability
was not weakened.

## 6. Listing management

`App\Http\Controllers\Admin\ListingModerationController` now supports:

- The existing pending queue (`index`).
- A paginated all-listings view (`all`) with title/description search and
  status filtering.
- Listing review page with seller, category, area, price, description, images,
  and moderation state.
- Existing approve and reject actions, with required rejection reason.
- Hard removal through `destroy`.

Removal behavior:

- Authorized with the new `remove` policy ability.
- Admins and superadmins may remove any listing they do not own.
- Self-removal is denied, matching the separation of duties for approve/reject.
- Removal runs in a database transaction, deletes image records through
  `ItemImageService`, and then deletes the listing.
- Favorites and conversations cascade-delete with the listing. Reports remain
  as moderation records with their `item_id` set to null through `nullOnDelete`.
- Removed listings immediately stop resolving on the public item page.

## 7. Report management

`App\Http\Controllers\Admin\ReportManagementController` provides:

- Paginated report listing with filters for status, target type, and reason.
- Search across report description, reporter name/phone, reported user
  name/phone, and listing title.
- Detail screen showing the reporter, description, listing, user, or
  conversation target, and participants.
- Status transitions to `reviewed`, `resolved`, or `dismissed`.
- `pending` is reserved for newly submitted reports and cannot be set through
  the review form.
- Authorized moderation actions on the reported listing and reported user,
  reusing the listing-removal and account-status endpoints.
- Deleted targets are handled gracefully and remain viewable as moderation
  records.

## 8. Marketplace settings

`App\Http\Controllers\Admin\SettingController` and
`App\Models\MarketplaceSetting` provide a singleton settings row.

- Editable fields: featured-listing price and featured duration in days.
- Defaults come from `config/marketplace.php` and are created lazily.
- Only validated fields are persisted.
- Price must be numeric, non-negative, and have at most two decimal places.
- Duration must be a whole number from 1 to 365 days.
- Any active admin or superadmin may view and update settings.
- The settings are stored but are not yet consumed by a featured-listing
  purchase flow, which belongs to a later phase.

## 9. Database migration

Created:

- `database/migrations/2026_12_03_130000_create_marketplace_settings_table.php`
  - `id`
  - `featured_listing_price` decimal(12,2), default 0
  - `featured_listing_duration_days` unsigned small integer, default 7
  - timestamps

The migration was applied with `php artisan migrate`. No `migrate:fresh`,
`db:wipe`, table drop, or truncation was used. No existing table was modified.

## 10. Models, policies, requests, and support code

### Models

- `App\Models\MarketplaceSetting`
  - fillable price and duration fields
  - decimal and integer casts
  - singleton `current()` accessor with config defaults
- `App\Models\User`
  - added `STATUSES` constant
- `App\Models\Report`
  - added `STATUS_RESOLVED`
  - added `REVIEW_STATUSES` (`reviewed`, `resolved`, `dismissed`)

### Policies

- `UserPolicy`: added `viewAny`, `view`, `manageStatus`, `manageSettings`, and
  `viewAdminDashboard`. The existing `updateRole` ability now backs the
  superadmin role-assignment action and remains unchanged.
- `ItemPolicy`: added `remove`.
- `ReportPolicy` (new): `viewAny`, `view`, `updateStatus`.
- `ReportPolicy` registered in `AppServiceProvider`.
- Existing `manageAccount`, `updateRole`, and moderation abilities remain
  unchanged.

### Form requests

- `App\Http\Requests\Admin\IndexUsersRequest`
- `App\Http\Requests\Admin\UpdateUserStatusRequest`
- `App\Http\Requests\Admin\UpdateUserRoleRequest`
- `App\Http\Requests\Admin\IndexListingsRequest`
- `App\Http\Requests\Admin\IndexReportsRequest`
- `App\Http\Requests\Admin\UpdateReportStatusRequest`
- `App\Http\Requests\Admin\UpdateMarketplaceSettingsRequest`

Search terms are stripped of tags/control characters, whitespace-normalized,
trimmed, and length-limited before use.

### Support

- `App\Support\LikePattern` builds literal contains patterns for
  `LIKE ? ESCAPE '!'`, so user-supplied `%` and `_` are never wildcards.

## 11. Views and navigation

Created:

- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/show.blade.php` — includes the superadmin-only
  role-assignment form.
- `resources/views/admin/listings/index.blade.php`
- `resources/views/admin/reports/index.blade.php`
- `resources/views/admin/reports/show.blade.php`
- `resources/views/admin/settings/edit.blade.php`
- `resources/views/admin/partials/nav.blade.php`
- `resources/views/admin/partials/user-status-actions.blade.php`

Modified:

- `resources/views/admin/listings/pending.blade.php` — added admin navigation.
- `resources/views/admin/listings/show.blade.php` — added admin navigation,
  all-listings link, and authorized removal panel.
- `resources/views/layouts/navigation.blade.php` — replaced the moderation-only
  admin link with an Admin link to the dashboard, active for all `admin.*`
  routes, in desktop and responsive navigation.

All new screens are responsive, use the existing design system, show session
status and validation errors, and include pagination where applicable.
Destructive forms require confirmation.

## 12. Localization

Added full English, Amharic, and Afaan Oromo translations:

- `lang/en/admin.php`
- `lang/am/admin.php`
- `lang/om/admin.php`
- `navigation.admin` in all three navigation files

Covered strings include navigation, statistics, filters, empty states, user
statuses, role assignment labels and confirmations, listing moderation, report
statuses and targets, settings, and validation messages.

## 13. Tests and results

New Phase 4 tests:

- `tests/Feature/Admin/AdminDashboardTest.php` — 7 tests
- `tests/Feature/Admin/AdminUserManagementTest.php` — 15 tests
- `tests/Feature/Admin/AdminListingManagementTest.php` — 9 tests
- `tests/Feature/Admin/AdminReportManagementTest.php` — 10 tests
- `tests/Feature/Admin/AdminSettingsTest.php` — 7 tests

Coverage includes:

- Admin and superadmin dashboard access, statistics, recent activity, filtered
  stat-card links, guest/user denial, and suspended/banned admin lockout.
- Search, filtering, pagination, detail pages, status changes, self-management
  denial, admin/superadmin hierarchy enforcement, invalid status validation,
  and localization.
- Superadmin promotion/demotion between `user` and `admin`, rejection of
  invalid, missing, and `superadmin` role submissions, denial of self and
  other-superadmin role changes, denial for admins and regular users, and
  role-form visibility limited to superadmins acting on manageable accounts.
- All-listing search/filter/pagination, review pages, removal with image
  cleanup, public visibility after removal, self-removal denial, regular-user
  denial, and preservation of the existing approve/reject flow.
- Report search/filter/pagination, item/user/conversation details, review
  statuses, rejection of `pending` and invalid statuses, reported-listing
  removal, reported-account actions, deleted-target handling, and localization.
- Settings access, defaults, persistence, zero-price support, validation
  failures, regular-user denial, and localization.

Actual commands and results:

- `php artisan test tests/Feature/Admin`
  → **48 passed (270 assertions)**
- `php artisan test`
  → **265 passed (1258 assertions)**
- `vendor/bin/pint --test <Phase 4 PHP files>`
  → **passed**
- `php artisan view:cache`
  → **passed**
- `npm run build`
  → **passed**
- `php artisan route:list --path=admin`
  → 16 admin routes registered
- `php artisan migrate`
  → marketplace settings migration applied successfully

The full suite confirms that authentication, OTP, listings, favorites, chat,
reporting, localization, and role/authorization behavior have not regressed.

## 14. Files created

- `app/Http/Controllers/Admin/DashboardController.php`
- `app/Http/Controllers/Admin/UserManagementController.php`
- `app/Http/Controllers/Admin/ReportManagementController.php`
- `app/Http/Controllers/Admin/SettingController.php`
- `app/Http/Requests/Admin/IndexUsersRequest.php`
- `app/Http/Requests/Admin/UpdateUserStatusRequest.php`
- `app/Http/Requests/Admin/UpdateUserRoleRequest.php`
- `app/Http/Requests/Admin/IndexListingsRequest.php`
- `app/Http/Requests/Admin/IndexReportsRequest.php`
- `app/Http/Requests/Admin/UpdateReportStatusRequest.php`
- `app/Http/Requests/Admin/UpdateMarketplaceSettingsRequest.php`
- `app/Models/MarketplaceSetting.php`
- `app/Policies/ReportPolicy.php`
- `app/Support/LikePattern.php`
- `database/migrations/2026_12_03_130000_create_marketplace_settings_table.php`
- `lang/en/admin.php`
- `lang/am/admin.php`
- `lang/om/admin.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/show.blade.php`
- `resources/views/admin/listings/index.blade.php`
- `resources/views/admin/reports/index.blade.php`
- `resources/views/admin/reports/show.blade.php`
- `resources/views/admin/settings/edit.blade.php`
- `resources/views/admin/partials/nav.blade.php`
- `resources/views/admin/partials/user-status-actions.blade.php`
- `tests/Feature/Admin/AdminDashboardTest.php`
- `tests/Feature/Admin/AdminUserManagementTest.php`
- `tests/Feature/Admin/AdminListingManagementTest.php`
- `tests/Feature/Admin/AdminReportManagementTest.php`
- `tests/Feature/Admin/AdminSettingsTest.php`
- `PHASE_4_COMPLETION_REPORT.md`

## 15. Files modified

- `app/Http/Controllers/Admin/ListingModerationController.php`
- `app/Models/Report.php`
- `app/Models/User.php`
- `app/Policies/ItemPolicy.php`
- `app/Policies/UserPolicy.php`
- `app/Providers/AppServiceProvider.php`
- `config/marketplace.php`
- `lang/en/navigation.php`
- `lang/am/navigation.php`
- `lang/om/navigation.php`
- `resources/views/admin/listings/pending.blade.php`
- `resources/views/admin/listings/show.blade.php`
- `resources/views/layouts/navigation.blade.php`
- `routes/web.php` — added the superadmin role-assignment route.
- `app/Http/Controllers/Admin/UserManagementController.php` — added
  `updateRole`.
- `resources/views/admin/users/show.blade.php` — added the role form.
- `lang/en/admin.php`, `lang/am/admin.php`, `lang/om/admin.php` — added role UI
  and validation strings.

## 16. Known issues and boundaries

- No functional blockers are known.
- Listing removal is intentionally a hard delete. It removes the listing and
  its images, cascades favorites and conversations, and preserves reports with a
  null target so moderation history is not silently erased.
- Marketplace settings are stored in a single row. This matches the current
  single-marketplace design; multi-tenant or per-area settings are out of scope.
- Featured price and duration are not yet used by a purchase flow. That belongs
  to a later phase.
- Admins cannot remove, approve, or reject their own listings. This is deliberate
  separation of duties and consistent with Phase 3 moderation rules.
- There is no audit log for administrative actions; one was not requested for
  Phase 4.
- Role assignment is limited to `user` and `admin`. Creating or promoting a
  `superadmin` remains a seeder-only operation and is intentionally unavailable
  in the admin UI.
- The repository-wide Pint state was not re-audited beyond the Phase 4 files.
  Targeted Pint checks for every new or changed Phase 4 PHP file pass.

## 17. Phase 4 checklist

- [x] Admin and superadmin can access a responsive dashboard with user, listing,
      and report statistics and recent activity.
- [x] Regular users, guests, suspended accounts, and banned accounts cannot
      access admin management screens.
- [x] Users can be listed, searched, filtered, paginated, and viewed.
- [x] Users can be suspended, reactivated, and banned.
- [x] Superadmins can promote users to admin and demote admins to user.
- [x] `superadmin` cannot be assigned through the UI, and no one can change
      their own role or another superadmin's role.
- [x] Self-management and unauthorized higher-level account changes are blocked.
- [x] All listings can be searched, filtered, paginated, reviewed, approved,
      rejected with a reason, and removed.
- [x] Public listing visibility rules are preserved, including after removal.
- [x] Reports can be searched, filtered, paginated, reviewed, and marked
      reviewed, resolved, or dismissed.
- [x] Authorized, confirmed actions can be taken on reported listings and
      accounts.
- [x] Featured-listing price and duration can be viewed, validated, and stored.
- [x] Every admin route and action enforces Admin/Superadmin authorization
      through middleware, policies, and form requests.
- [x] English, Amharic, and Afaan Oromo translations are present.
- [x] Phase 4 feature tests pass: **48 passed (270 assertions)**.
- [x] Full application test suite passes: **265 passed (1258 assertions)**.
- [x] Migration, Blade view cache, targeted Pint checks, and production asset
      build succeed.
- [x] No `migrate:fresh` or `db:wipe` was used.
- [x] Phase 1, Phase 2, and Phase 3 functionality remains intact.
- [x] No Phase 5 work was started.

**Phase 4 is complete. Do not begin Phase 5 without explicit instruction.**
