<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CategoryAttributeValidator
{
    /**
     * Validate and normalize category-specific attributes against the schema.
     *
     * @param  array<string, mixed>|null  $input
     * @return array<string, mixed>
     */
    public function validate(Category $category, ?array $input): array
    {
        $schema = $category->attributeSchema();
        $input = $input ?? [];

        $allowed = array_column($schema, 'key');
        $unknown = array_diff(array_keys($input), $allowed);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'attributes' => __('listings.validation.attributes_unknown', [
                    'keys' => implode(', ', $unknown),
                ]),
            ]);
        }

        if ($schema === []) {
            return [];
        }

        $rules = [];
        $messages = [];

        foreach ($schema as $field) {
            $key = $field['key'];
            $ruleKey = 'attributes.'.$key;
            $fieldRules = [];

            if (! empty($field['required'])) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            $fieldRules[] = match ($field['type'] ?? 'string') {
                'integer' => 'integer',
                'numeric' => 'numeric',
                default => 'string',
            };

            if (($field['type'] ?? 'string') === 'string') {
                $fieldRules[] = 'max:255';
            }

            $rules[$ruleKey] = $fieldRules;
        }

        $validator = Validator::make(
            ['attributes' => $input],
            $rules,
            $messages,
            collect($schema)->mapWithKeys(
                fn (array $field) => ['attributes.'.$field['key'] => $field['key']]
            )->all()
        );

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated()['attributes'] ?? [];

        $normalized = [];

        foreach ($schema as $field) {
            $key = $field['key'];

            if (! array_key_exists($key, $validated) || $validated[$key] === null || $validated[$key] === '') {
                continue;
            }

            $normalized[$key] = match ($field['type'] ?? 'string') {
                'integer' => (int) $validated[$key],
                'numeric' => $validated[$key] + 0,
                default => is_string($validated[$key]) ? trim($validated[$key]) : $validated[$key],
            };
        }

        return $normalized;
    }
}
