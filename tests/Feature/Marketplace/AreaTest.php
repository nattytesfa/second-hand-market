<?php

namespace Tests\Feature\Marketplace;

use App\Enums\AreaType;
use App\Models\Area;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_area_parent_child_relationships(): void
    {
        $subCity = Area::factory()->create([
            'name_en' => '[SAMPLE] Sub-City',
            'type' => AreaType::SubCity,
        ]);

        $kebele = Area::factory()->kebele($subCity)->create([
            'name_en' => '[SAMPLE] Kebele',
        ]);

        $neighborhood = Area::factory()->neighborhood($kebele)->create([
            'name_en' => '[SAMPLE] Neighborhood',
        ]);

        $this->assertTrue($kebele->parent->is($subCity));
        $this->assertTrue($neighborhood->parent->is($kebele));
        $this->assertTrue($subCity->children->contains($kebele));
        $this->assertTrue($kebele->children->contains($neighborhood));
        $this->assertSame(AreaType::SubCity, $subCity->type);
        $this->assertSame(AreaType::Kebele, $kebele->type);
        $this->assertSame(AreaType::Neighborhood, $neighborhood->type);
    }

    public function test_translated_area_names_follow_application_locale(): void
    {
        $area = Area::factory()->create([
            'name_en' => '[SAMPLE] East',
            'name_am' => '[ናሙና] ምስራቅ',
            'name_om' => '[Fakkeenya] Bahaa',
        ]);

        app()->setLocale('en');
        $this->assertSame('[SAMPLE] East', $area->translatedName());

        app()->setLocale('am');
        $this->assertSame('[ናሙና] ምስራቅ', $area->name);

        app()->setLocale('om');
        $this->assertSame('[Fakkeenya] Bahaa', $area->translatedName());
    }

    public function test_inactive_areas_are_supported(): void
    {
        $area = Area::factory()->inactive()->create();

        $this->assertFalse($area->fresh()->is_active);
    }
}
