@php
    $isEdit = isset($item);
    $selectedParent = old(
        'parent_category_id',
        $isEdit ? ($item->category->parent_id ?? $item->category_id) : null
    );
    $selectedCategory = old(
        'category_id',
        $isEdit && $item->category->parent_id ? $item->category_id : null
    );
    $selectedAttributes = old('attributes', $isEdit ? ($item->attributes ?? []) : []);
@endphp

<div
    x-data="listingForm({
        categories: @js($categories->map(fn ($category) => [
            'id' => $category->id,
            'name' => $category->translatedName(),
            'children' => $category->children->map(fn ($child) => [
                'id' => $child->id,
                'name' => $child->translatedName(),
            ])->values(),
        ])->values()),
        schemas: @js($attributeSchemas),
        parentId: @js($selectedParent ? (string) $selectedParent : ''),
        categoryId: @js($selectedCategory ? (string) $selectedCategory : ''),
        attributes: @js($selectedAttributes),
        maxImages: {{ (int) $maxImages }},
        labels: {
            brand: @js(__('listings.attributes.brand')),
            model: @js(__('listings.attributes.model')),
            storage: @js(__('listings.attributes.storage')),
            ram: @js(__('listings.attributes.ram')),
            color: @js(__('listings.attributes.color')),
            year: @js(__('listings.attributes.year')),
            mileage: @js(__('listings.attributes.mileage')),
            transmission: @js(__('listings.attributes.transmission')),
            fuel_type: @js(__('listings.attributes.fuel_type')),
            material: @js(__('listings.attributes.material')),
            dimensions: @js(__('listings.attributes.dimensions')),
            specifications: @js(__('listings.attributes.specifications')),
        }
    })"
    class="space-y-6"
>
    <div>
        <x-input-label for="title" :value="__('listings.fields.title')" />
        <x-text-input id="title" name="title" type="text" class="mt-1.5 block w-full" :value="old('title', $item->title ?? '')" required maxlength="120" />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" :value="__('listings.fields.description')" />
        <textarea id="description" name="description" rows="5" required class="mt-1.5 block w-full rounded-xl border-forest/15 bg-white text-ink shadow-sm focus:border-forest-soft focus:ring-forest-soft/40">{{ old('description', $item->description ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="parent_category_id" :value="__('listings.fields.category')" />
            <select id="parent_category_id" name="parent_category_id" x-model="parentId" @change="onParentChange()" required class="mt-1.5 block w-full rounded-xl border-forest/15 bg-white text-ink shadow-sm focus:border-forest-soft focus:ring-forest-soft/40">
                <option value="">—</option>
                <template x-for="category in categories" :key="category.id">
                    <option :value="String(category.id)" x-text="category.name"></option>
                </template>
            </select>
            <x-input-error :messages="$errors->get('parent_category_id')" class="mt-2" />
        </div>

        <div x-show="hasChildren" x-cloak>
            <x-input-label for="category_id" :value="__('listings.fields.subcategory')" />
            <select id="category_id" name="category_id" x-model="categoryId" @change="refreshSchema()" class="mt-1.5 block w-full rounded-xl border-forest/15 bg-white text-ink shadow-sm focus:border-forest-soft focus:ring-forest-soft/40">
                <option value="">—</option>
                <template x-for="child in currentChildren" :key="child.id">
                    <option :value="String(child.id)" x-text="child.name"></option>
                </template>
            </select>
            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
        </div>
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="area_id" :value="__('listings.fields.area')" />
            <select id="area_id" name="area_id" required class="mt-1.5 block w-full rounded-xl border-forest/15 bg-white text-ink shadow-sm focus:border-forest-soft focus:ring-forest-soft/40">
                <option value="">—</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected((string) old('area_id', $item->area_id ?? '') === (string) $area->id)>
                        {{ $area->translatedName() }} ({{ $area->type->value }})
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-stone">{{ __('listings.help.area') }}</p>
            <x-input-error :messages="$errors->get('area_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="condition" :value="__('listings.fields.condition')" />
            <select id="condition" name="condition" required class="mt-1.5 block w-full rounded-xl border-forest/15 bg-white text-ink shadow-sm focus:border-forest-soft focus:ring-forest-soft/40">
                @foreach ($conditions as $condition)
                    <option value="{{ $condition->value }}" @selected(old('condition', $item->condition->value ?? '') === $condition->value)>
                        {{ __('listings.condition.'.$condition->value) }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('condition')" class="mt-2" />
        </div>
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="price" :value="__('listings.fields.price')" />
            <x-text-input id="price" name="price" type="number" step="0.01" min="1" class="mt-1.5 block w-full" :value="old('price', $item->price ?? '')" required />
            <x-input-error :messages="$errors->get('price')" class="mt-2" />
            <label class="mt-3 inline-flex items-center gap-2 text-sm text-ink">
                <input type="checkbox" name="is_negotiable" value="1" class="rounded border-forest/20 text-forest focus:ring-forest-soft/40" @checked(old('is_negotiable', $item->is_negotiable ?? false))>
                {{ __('listings.fields.negotiable') }}
            </label>
        </div>

        <div>
            <x-input-label for="purchase_year" :value="__('listings.fields.purchase_year')" />
            <x-text-input id="purchase_year" name="purchase_year" type="number" min="1970" max="{{ date('Y') }}" class="mt-1.5 block w-full" :value="old('purchase_year', $item->purchase_year ?? '')" />
            <x-input-error :messages="$errors->get('purchase_year')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="reason_for_selling" :value="__('listings.fields.reason_for_selling')" />
        <x-text-input id="reason_for_selling" name="reason_for_selling" type="text" class="mt-1.5 block w-full" :value="old('reason_for_selling', $item->reason_for_selling ?? '')" maxlength="500" />
        <x-input-error :messages="$errors->get('reason_for_selling')" class="mt-2" />
    </div>

    <div x-show="schema.length" x-cloak class="rounded-xl border border-forest/10 bg-fog/60 p-4">
        <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.attributes') }}</h3>
        <p class="mt-1 text-sm text-stone">{{ __('listings.help.category_attributes') }}</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <template x-for="field in schema" :key="field.key">
                <div>
                    <label class="block text-sm font-medium text-ink" :for="'attr_'+field.key" x-text="labels[field.key] || field.key"></label>
                    <input
                        :id="'attr_'+field.key"
                        :name="'attributes['+field.key+']'"
                        :type="field.type === 'integer' || field.type === 'numeric' ? 'number' : 'text'"
                        class="mt-1.5 block w-full rounded-xl border-forest/15 bg-white text-ink shadow-sm focus:border-forest-soft focus:ring-forest-soft/40"
                        x-model="attributes[field.key]"
                    >
                </div>
            </template>
        </div>
        <x-input-error :messages="$errors->get('attributes')" class="mt-2" />
        <x-input-error :messages="collect($errors->get('attributes.*'))->flatten()->all()" class="mt-2" />
    </div>

    <div>
        <x-input-label for="images" :value="__('listings.fields.images')" />
        <p class="mt-1 text-sm text-stone">{{ __('listings.help.images', ['max' => $maxImages]) }}</p>
        <input
            id="images"
            name="images[]"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            multiple
            @change="onImagesSelected($event)"
            @if (! $isEdit) required @endif
            class="mt-2 block w-full text-sm text-stone file:me-3 file:rounded-lg file:border-0 file:bg-mist file:px-3 file:py-2 file:text-sm file:font-semibold file:text-ink hover:file:bg-forest/10"
        >
        <x-input-error :messages="$errors->get('images')" class="mt-2" />
        <x-input-error :messages="collect($errors->get('images.*'))->flatten()->all()" class="mt-2" />

        <input type="hidden" name="primary_image_index" :value="primaryIndex">

        <div x-show="previews.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <template x-for="(preview, index) in previews" :key="preview">
                <button type="button" @click="primaryIndex = index" class="relative overflow-hidden rounded-xl border-2" :class="primaryIndex === index ? 'border-forest' : 'border-transparent'">
                    <img :src="preview" alt="" class="aspect-square w-full object-cover">
                    <span x-show="primaryIndex === index" class="absolute inset-x-0 bottom-0 bg-forest/90 px-2 py-1 text-center text-xs font-semibold text-white">{{ __('listings.fields.primary') }}</span>
                </button>
            </template>
        </div>
    </div>
</div>

<script>
    function listingForm(config) {
        return {
            categories: config.categories,
            schemas: config.schemas,
            parentId: config.parentId || '',
            categoryId: config.categoryId || '',
            attributes: config.attributes || {},
            schema: [],
            previews: [],
            primaryIndex: 0,
            labels: config.labels,
            get currentChildren() {
                const parent = this.categories.find((category) => String(category.id) === String(this.parentId));
                return parent ? parent.children : [];
            },
            get hasChildren() {
                return this.currentChildren.length > 0;
            },
            get leafId() {
                return this.hasChildren ? this.categoryId : this.parentId;
            },
            onParentChange() {
                this.categoryId = '';
                this.refreshSchema();
            },
            refreshSchema() {
                const id = this.leafId;
                this.schema = id && this.schemas[id] ? this.schemas[id] : [];
            },
            onImagesSelected(event) {
                const files = Array.from(event.target.files || []).slice(0, config.maxImages);
                this.previews.forEach((url) => URL.revokeObjectURL(url));
                this.previews = files.map((file) => URL.createObjectURL(file));
                this.primaryIndex = 0;
            },
            init() {
                this.refreshSchema();
            }
        };
    }
</script>
