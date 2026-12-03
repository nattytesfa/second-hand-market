<?php

/**
 * Category-specific attribute schemas stored in items.attributes (JSON).
 *
 * Keys are category slugs. Phase 2.2 will use these definitions for
 * server-side validation; Phase 2.1 only defines the expected shapes.
 *
 * @return array<string, array{fields: list<array{key: string, type: string, required?: bool}>}>
 */
return [

    'phones-tablets' => [
        'fields' => [
            ['key' => 'brand', 'type' => 'string', 'required' => true],
            ['key' => 'model', 'type' => 'string', 'required' => true],
            ['key' => 'storage', 'type' => 'string', 'required' => false],
            ['key' => 'ram', 'type' => 'string', 'required' => false],
            ['key' => 'color', 'type' => 'string', 'required' => false],
        ],
    ],

    'vehicles' => [
        'fields' => [
            ['key' => 'brand', 'type' => 'string', 'required' => true],
            ['key' => 'model', 'type' => 'string', 'required' => true],
            ['key' => 'year', 'type' => 'integer', 'required' => false],
            ['key' => 'mileage', 'type' => 'integer', 'required' => false],
            ['key' => 'transmission', 'type' => 'string', 'required' => false],
            ['key' => 'fuel_type', 'type' => 'string', 'required' => false],
        ],
    ],

    'furniture' => [
        'fields' => [
            ['key' => 'material', 'type' => 'string', 'required' => false],
            ['key' => 'dimensions', 'type' => 'string', 'required' => false],
            ['key' => 'color', 'type' => 'string', 'required' => false],
        ],
    ],

    'electronics' => [
        'fields' => [
            ['key' => 'brand', 'type' => 'string', 'required' => false],
            ['key' => 'model', 'type' => 'string', 'required' => false],
            ['key' => 'specifications', 'type' => 'string', 'required' => false],
        ],
    ],

];
