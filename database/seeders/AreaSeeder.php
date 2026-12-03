<?php

namespace Database\Seeders;

use App\Enums\AreaType;
use App\Models\Area;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    /**
     * Seed initial Adama area hierarchy.
     *
     * IMPORTANT: Records below are SAMPLE placeholders, not a verified official
     * list of Adama sub-cities, kebeles, or neighborhoods. Replace these with
     * authoritative geographical data when available.
     *
     * Safe to re-run: matched by name_en + type + parent_id via firstOrCreate.
     * Existing rows are never deleted or overwritten.
     */
    public function run(): void
    {
        foreach ($this->sampleAreas() as $subCityData) {
            $subCity = $this->findOrCreateArea($subCityData, null, AreaType::SubCity);

            foreach ($subCityData['kebeles'] as $kebeleData) {
                $kebele = $this->findOrCreateArea($kebeleData, $subCity, AreaType::Kebele);

                foreach ($kebeleData['neighborhoods'] as $neighborhoodData) {
                    $this->findOrCreateArea($neighborhoodData, $kebele, AreaType::Neighborhood);
                }
            }
        }
    }

    /**
     * @param  array{name_en: string, name_am: string, name_om: string}  $data
     */
    private function findOrCreateArea(array $data, ?Area $parent, AreaType $type): Area
    {
        return Area::query()->firstOrCreate(
            [
                'name_en' => $data['name_en'],
                'type' => $type->value,
                'parent_id' => $parent?->id,
            ],
            [
                'name_am' => $data['name_am'],
                'name_om' => $data['name_om'],
                'is_active' => true,
            ]
        );
    }

    /**
     * Sample Adama hierarchy for development only.
     *
     * @return list<array{
     *     name_en: string,
     *     name_am: string,
     *     name_om: string,
     *     kebeles: list<array{
     *         name_en: string,
     *         name_am: string,
     *         name_om: string,
     *         neighborhoods: list<array{name_en: string, name_am: string, name_om: string}>
     *     }>
     * }>
     */
    private function sampleAreas(): array
    {
        return [
            [
                'name_en' => '[SAMPLE] Adama Sub-City North',
                'name_am' => '[ናሙና] አዳማ ሰሜን ክፍለ ከተማ',
                'name_om' => '[Fakkeenya] Adaamaa Magaalaa Kaabaa',
                'kebeles' => [
                    [
                        'name_en' => '[SAMPLE] Kebele 01',
                        'name_am' => '[ናሙና] ቀበሌ 01',
                        'name_om' => '[Fakkeenya] Ganda 01',
                        'neighborhoods' => [
                            [
                                'name_en' => '[SAMPLE] Neighborhood A',
                                'name_am' => '[ናሙና] ሰፈር ሀ',
                                'name_om' => '[Fakkeenya] Olla A',
                            ],
                            [
                                'name_en' => '[SAMPLE] Neighborhood B',
                                'name_am' => '[ናሙና] ሰፈር ለ',
                                'name_om' => '[Fakkeenya] Olla B',
                            ],
                        ],
                    ],
                    [
                        'name_en' => '[SAMPLE] Kebele 02',
                        'name_am' => '[ናሙና] ቀበሌ 02',
                        'name_om' => '[Fakkeenya] Ganda 02',
                        'neighborhoods' => [
                            [
                                'name_en' => '[SAMPLE] Neighborhood C',
                                'name_am' => '[ናሙና] ሰፈር ሐ',
                                'name_om' => '[Fakkeenya] Olla C',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name_en' => '[SAMPLE] Adama Sub-City South',
                'name_am' => '[ናሙና] አዳማ ደቡብ ክፍለ ከተማ',
                'name_om' => '[Fakkeenya] Adaamaa Magaalaa Kibbaa',
                'kebeles' => [
                    [
                        'name_en' => '[SAMPLE] Kebele 03',
                        'name_am' => '[ናሙና] ቀበሌ 03',
                        'name_om' => '[Fakkeenya] Ganda 03',
                        'neighborhoods' => [
                            [
                                'name_en' => '[SAMPLE] Neighborhood D',
                                'name_am' => '[ናሙና] ሰፈር መ',
                                'name_om' => '[Fakkeenya] Olla D',
                            ],
                            [
                                'name_en' => '[SAMPLE] Neighborhood E',
                                'name_am' => '[ናሙና] ሰፈር ሠ',
                                'name_om' => '[Fakkeenya] Olla E',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name_en' => '[SAMPLE] Adama Sub-City East',
                'name_am' => '[ናሙና] አዳማ ምስራቅ ክፍለ ከተማ',
                'name_om' => '[Fakkeenya] Adaamaa Magaalaa Bahaa',
                'kebeles' => [
                    [
                        'name_en' => '[SAMPLE] Kebele 04',
                        'name_am' => '[ናሙና] ቀበሌ 04',
                        'name_om' => '[Fakkeenya] Ganda 04',
                        'neighborhoods' => [
                            [
                                'name_en' => '[SAMPLE] Neighborhood F',
                                'name_am' => '[ናሙና] ሰፈር ረ',
                                'name_om' => '[Fakkeenya] Olla F',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
