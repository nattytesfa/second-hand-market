# Phase 2.2 — Listing Creation & Management: Completion Report

## 0. Inspection before implementation

- Reviewed the existing Phase 1 and Phase 2.1 code: authentication, phone
  verification, active-account middleware, roles/policies, category and area
  models/migrations/seeders, the `items` table, localization setup, and the
  existing listing scaffolding.
- No `PHASE_2_1_COMPLETION_REPORT.md` exists in the repository, so Phase 2.1 was
  verified from code, migrations, and tests instead of a written report.
- The pre-existing Phase 2.2 scaffold was incomplete (controllers referenced
  missing authorization traits, moderation used unavailable `bccomp()`, and
  Intervention Image used a removed v4 API). It was completed and fixed rather
  than rewritten, preserving all Phase 1 and Phase 2.1 behavior.
- Existing database records were not reset or destroyed. No new migration was
  required for images because the `item_images` migration already existed and had
  run; it was verified against the requested schema.

## 1. Features implemented

### Listing management

- Create, view, edit, delete, and mark-as-sold for the signed-in owner.
- “My listings” index showing the owner's listings with primary image, status,
  price, category, area, and pagination.
- Owner-only listing details page with image gallery, moderation notices,
  rejection reason, and actions.
- New listings are always created as `pending`; `is_featured` is forced to
  `false`, `featured_until` to `null`, and `views` to `0` server-side.
- Owners can mark `pending`/`active` listings as sold; sold listings cannot be
  edited.
- Rejected listings are resubmitted as `pending` when edited.
- Substantive edits to an `active` listing return it to `pending` for
  re-approval. Image additions/removals/primary changes on an active listing do
  the same.
- Category/subcategory selection, active Adama area, ETB price, negotiable
  toggle, condition, reason for selling, purchase year, and category-specific
  attributes.
- Responsive Blade pages (create, edit, index, show) built with existing Tailwind
  components and Alpine.js.

### Images

- 1–8 images per listing; multiple upload on create and an add-photos form on
  edit/show.
- Client-side previews with per-file removal before submit, and primary-image
  selection via a submitted `primary_image_index`.
- Server-side individual image removal and “set as primary” endpoints.
- At least one image must remain; deleting the last image is rejected.
- Images from another listing cannot be removed or promoted (404/403).
- Uploaded files are stored on Laravel’s `public` disk under a dedicated
  marketplace directory with UUID filenames.
- Records and files are deleted together; failed transactions clean up files
  already written to avoid orphans.

### Localization

- English, Amharic, and Afaan Oromo listing translations under
  `lang/{en,am,om}/listings.php`.
- Navigation and common translation keys extended for “My Listings”.

## 2. Files created and modified

### Created for Phase 2.2

| Area | Files |
| --- | --- |
| Controllers | `app/Http/Controllers/ItemController.php`, `app/Http/Controllers/ItemImageController.php` |
| Form requests | `app/Http/Requests/Listings/StoreItemRequest.php`, `UpdateItemRequest.php`, `StoreItemImagesRequest.php`, `Concerns/ValidatesListingPayload.php` |
| Models | `app/Models/Item.php`, `app/Models/ItemImage.php` |
| Policies | `app/Policies/ItemPolicy.php`, `app/Policies/ItemImagePolicy.php` |
| Services | `app/Services/ItemImageService.php`, `InterventionItemImageProcessor.php`, `PassthroughItemImageProcessor.php`, `Contracts/ItemImageProcessor.php`, `CategoryAttributeValidator.php` |
| Config | `config/marketplace.php` |
| Migrations | `database/migrations/2026_03_03_120000_create_item_images_table.php` (Phase 2.1 file, verified) |
| Factories | `database/factories/ItemFactory.php`, `ItemImageFactory.php` |
| Views | `resources/views/listings/create.blade.php`, `edit.blade.php`, `index.blade.php`, `show.blade.php`, `partials/form.blade.php` |
| Translations | `lang/en/listings.php`, `lang/am/listings.php`, `lang/om/listings.php` |
| Tests | `tests/Feature/Marketplace/ListingManagementTest.php` |

Phase 2.1 files (categories, areas, items, seeders, base factories, and their
tests) remain uncommitted in the working tree alongside this phase and were not
rewritten.

### Modified

| File | Change |
| --- | --- |
| `app/Http/Controllers/Controller.php` | Added `AuthorizesRequests` and `ValidatesRequests` traits so `$this->authorize()` works. |
| `app/Models/User.php` | Added the `items()` has-many relationship. |
| `app/Providers/AppServiceProvider.php` | Registered item/image policies and bound the image processor (Intervention when GD/Imagick exist, passthrough otherwise). |
| `routes/web.php` | Added listing and image routes behind `auth`, `account.active`, and `phone.verified`. |
| `database/seeders/DatabaseSeeder.php` | Registered `CategorySeeder` and `AreaSeeder`. |
| `resources/views/layouts/navigation.blade.php` | Added “My Listings” navigation entry. |
| `lang/{en,am,om}/common.php` | Added listing-related common strings. |
| `lang/{en,am,om}/navigation.php` | Added “My Listings” navigation label. |
| `composer.json` / `composer.lock` | Added `intervention/image-laravel` `^4.1`. |

## 3. Database migrations

Verified `database/migrations/2026_03_03_120000_create_item_images_table.php`:

```php
Schema::create('item_images', function (Blueprint $table) {
    $table->id();
    $table->foreignId('item_id')->constrained()->cascadeOnDelete();
    $table->string('path');
    $table->boolean('is_primary')->default(false);
    $table->timestamps();

    $table->index(['item_id', 'is_primary']);
});
```

- Matches the required `id`, `item_id`, `path`, `is_primary`, timestamps shape.
- Cascades image rows when a listing is deleted.
- The migration was already applied; no duplicate or conflicting migration was
  added.

The related `items` table stores title, description, category, area, price,
negotiable flag, condition, selling reason, purchase year, JSON attributes,
status, rejection reason, feature fields, and views.

## 4. Image processing

- Contract: `App\Services\Contracts\ItemImageProcessor`.
- Production implementation: `InterventionItemImageProcessor` uses Intervention
  Image v4 to read the upload, `scaleDown()` to fit within 1600×1600, and
  re-encode as JPEG with configurable quality (82) and metadata stripping.
- Filenames are generated with `Str::uuid()` and stored under
  `marketplace/items/{item_id}/`, preventing collisions and path traversal.
- Storage failures throw, rolling back the database transaction and removing any
  files already written.
- `ItemImageService` enforces per-listing totals before writing, keeps exactly
  one primary image, promotes the oldest image when a primary is removed, and
  requeues active listings for moderation.
- Graceful fallback: `PassthroughItemImageProcessor` stores unique files when
  neither GD nor Imagick is available (used on this host). See Known Issues.

## 5. Storage configuration

`config/marketplace.php`:

```php
'images' => [
    'disk' => 'public',
    'directory' => 'marketplace/items',
    'max_per_item' => 8,
    'min_per_item' => 1,
    'max_kilobytes' => 5120,
    'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    'max_width' => 1600,
    'max_height' => 1600,
    'jpeg_quality' => 82,
],
```

- Uses the `public` disk (`storage/app/public`) and the existing
  `public/storage` symlink, so images are served from
  `/storage/marketplace/items/...`.
- `php artisan storage:link` creates the symlink on a fresh deployment; it
  already exists locally.
- Listing limits live in the same config (`title`, `description`, `price`,
  `purchase_year`).

## 6. Authorization

- `ItemPolicy`
  - `viewAny` / `create`: active account + verified phone.
  - `view` / `delete`: owner only, active account + verified phone.
  - `update` / `manageImages`: owner, active, verified, and not sold.
  - `markSold`: owner, active, verified, and status is `pending` or `active`.
- `ItemImagePolicy`
  - `delete` / `setPrimary`: allowed only when the parent listing is manageable
    by the user.
- Controllers call `$this->authorize(...)`; form requests also authorize
  (`StoreItemRequest`, `UpdateItemRequest`, `StoreItemImagesRequest`).
- Image endpoints verify the image belongs to the route listing, preventing
  cross-listing manipulation.
- Routes require `auth`, `account.active`, and `phone.verified` middleware.
- CSRF protection is active on all POST/PUT/PATCH/DELETE routes.
- Mass assignment is limited by the `Item` fillable list; `status`,
  `is_featured`, `featured_until`, `views`, `rejection_reason`, and `user_id` are
  absent and rejected by validation as prohibited.
- Ownership is derived from the authenticated user, never from submitted input.

## 7. Validation

Server-side rules (`ValidatesListingPayload`) enforce:

- Title: required, 5–120 characters.
- Description: required, 20–5000 characters.
- Parent category: required, active, top-level.
- Subcategory: required when the parent has active children; must belong to the
  selected parent; rejected when it does not belong.
- Area: required and active.
- Price: required numeric, minimum 1, maximum 999,999,999.99 ETB.
- Negotiable: boolean.
- Condition: one of the `ItemCondition` enum values.
- Reason for selling: optional, max 500 characters.
- Purchase year: optional integer between 1970 and the current year.
- Attributes: optional array, validated against the selected leaf category's
  schema (required fields, types, allowed keys); unexpected keys are rejected;
  categories without a schema reject any attributes.
- Images: required on create (1–8), optional on update; each must be a real
  image with MIME `jpg/jpeg/png/webp` and max 5 MB (5120 KB).
- `primary_image_index`: optional integer in range.
- Privileged fields (`status`, `is_featured`, `featured_until`, `user_id`,
  `rejection_reason`, `views`) are `prohibited`.
- Total image count across existing + new uploads cannot exceed 8.
- Deleting the only remaining image is rejected with a validation error.

Validation errors are localized through `lang/*/listings.php`.

## 8. Automated test results

New listing tests in `tests/Feature/Marketplace/ListingManagementTest.php`
(25 tests, 99 assertions) cover:

- Verified user can create a listing (pending, not featured, correct owner,
  category, images, primary image, attributes, file stored).
- Unverified, suspended, and banned users cannot create listings.
- Invalid category, area, price, and purchase year are rejected.
- Title/description length limits.
- Category-specific attribute validation and rejection of attributes for
  categories without a schema.
- Create page renders for a verified user.
- Invalid images and maximum image count.
- Multiple image upload with primary selection.
- Adding images beyond the total limit.
- The last image cannot be removed.
- Rejected listing edit resubmits for review.
- Owner can view, edit, and delete; another user cannot.
- Owner can mark a listing sold.
- Status/featured cannot be mass-assigned.
- Image removal and primary update.
- Images from another listing cannot be manipulated.
- Editing an approved listing returns it to pending.
- Adding images to an active listing requires re-approval.

Commands and results (run serially; the shared MySQL test database does not
support two suites at once):

```text
php artisan test
Tests:    129 passed (545 assertions)

php artisan test tests/Feature/Marketplace
Tests:    45 passed (187 assertions)

php artisan test tests/Feature/Marketplace/ListingManagementTest.php
Tests:    25 passed (99 assertions)

./vendor/bin/pint --test <phase 2.2 paths>
{"tool":"pint","result":"passed"}
```

Tests use `Storage::fake('public')` and generate valid JPEG bytes without GD.
Image assertions use `reorder('id')` because the `images()` relation orders the
primary image first.

## 9. Known issues / limitations

1. **No Phase 2.1 completion report** exists in the repo; Phase 2.1 behavior was
   verified from code and tests.
2. **GD and Imagick are unavailable in this environment.** The service container
   therefore uses `PassthroughItemImageProcessor`, so resize/optimize is not
   exercised at runtime locally. Production must enable `php-gd` (or Imagick) to
   activate `InterventionItemImageProcessor`. The Intervention code itself is
   implemented and Pint-clean.
3. **Test suites must run serially.** Concurrent `php artisan test` invocations
   share the MySQL `adama_market_test` database and will interfere with each
   other. The results above are from serial runs.
4. Deleting the last image is deliberately blocked; users must upload a
   replacement first. This keeps every listing with at least one image.
5. Admin approval, public browsing/search, favorites, chat, reports, featured
   payments, and Telebirr/M-Pesa are intentionally out of scope for Phase 2.2.
6. All Phase 2.2 work is currently uncommitted in the working tree.

## 10. Run commands

```bash
# Install/update dependencies (adds intervention/image-laravel)
composer install

# Configure environment
cp .env.example .env        # if not already configured
php artisan key:generate

# Database
php artisan migrate
php artisan db:seed          # includes CategorySeeder and AreaSeeder
php artisan storage:link     # creates public/storage -> storage/app/public

# Serve
php artisan serve

# Tests and formatting
php artisan test
php artisan test tests/Feature/Marketplace
./vendor/bin/pint

# Cache reset after config/view changes
php artisan optimize:clear
```

Phase 2.2 is complete. Phase 2.3 was not started.
