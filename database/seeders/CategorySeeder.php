<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed main categories and subcategories.
     *
     * Safe to re-run: categories are matched by unique slug via firstOrCreate.
     * Existing rows are never deleted or overwritten, so manually maintained
     * translations and active flags stay intact.
     */
    public function run(): void
    {
        foreach ($this->catalogue() as $main) {
            $parent = Category::query()->firstOrCreate(
                ['slug' => $main['slug']],
                [
                    'name_en' => $main['name_en'],
                    'name_am' => $main['name_am'],
                    'name_om' => $main['name_om'],
                    'parent_id' => null,
                    'is_active' => true,
                ]
            );

            foreach ($main['children'] as $child) {
                Category::query()->firstOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'name_en' => $child['name_en'],
                        'name_am' => $child['name_am'],
                        'name_om' => $child['name_om'],
                        'parent_id' => $parent->id,
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    /**
     * @return list<array{
     *     slug: string,
     *     name_en: string,
     *     name_am: string,
     *     name_om: string,
     *     children: list<array{slug: string, name_en: string, name_am: string, name_om: string}>
     * }>
     */
    private function catalogue(): array
    {
        return [
            [
                'slug' => 'phones-tablets',
                'name_en' => 'Phones & Tablets',
                'name_am' => 'ስልኮች እና ታብሌቶች',
                'name_om' => 'Bilbilaalee fi Taabileetota',
                'children' => [
                    [
                        'slug' => 'smartphones',
                        'name_en' => 'Smartphones',
                        'name_am' => 'ስማርትፎኖች',
                        'name_om' => 'Bilbilaalee Qaroo',
                    ],
                    [
                        'slug' => 'feature-phones',
                        'name_en' => 'Feature Phones',
                        'name_am' => 'ተራ ስልኮች',
                        'name_om' => 'Bilbilaalee Aadaa',
                    ],
                    [
                        'slug' => 'tablets',
                        'name_en' => 'Tablets',
                        'name_am' => 'ታብሌቶች',
                        'name_om' => 'Taabileetota',
                    ],
                    [
                        'slug' => 'phone-accessories',
                        'name_en' => 'Phone Accessories',
                        'name_am' => 'የስልክ መለዋወጫዎች',
                        'name_om' => 'Meeshaalee Bilbilaa',
                    ],
                ],
            ],
            [
                'slug' => 'electronics',
                'name_en' => 'Electronics',
                'name_am' => 'ኤሌክትሮኒክስ',
                'name_om' => 'Elektroniksii',
                'children' => [
                    [
                        'slug' => 'tvs',
                        'name_en' => 'TVs',
                        'name_am' => 'ቴሌቪዥኖች',
                        'name_om' => 'TV-wwan',
                    ],
                    [
                        'slug' => 'audio-headphones',
                        'name_en' => 'Audio & Headphones',
                        'name_am' => 'ኦዲዮ እና የጆሮ ማዳመጫ',
                        'name_om' => 'Sagalee fi Gurra Dhaggeeffattuu',
                    ],
                    [
                        'slug' => 'cameras',
                        'name_en' => 'Cameras',
                        'name_am' => 'ካሜራዎች',
                        'name_om' => 'Kaameraawwan',
                    ],
                    [
                        'slug' => 'gaming',
                        'name_en' => 'Gaming',
                        'name_am' => 'ጨዋታ',
                        'name_om' => 'Tapha',
                    ],
                ],
            ],
            [
                'slug' => 'computers-accessories',
                'name_en' => 'Computers & Accessories',
                'name_am' => 'ኮምፒውተሮች እና መለዋወጫዎች',
                'name_om' => 'Kompiitarota fi Meeshaalee Dabalataa',
                'children' => [
                    [
                        'slug' => 'laptops',
                        'name_en' => 'Laptops',
                        'name_am' => 'ላፕቶፖች',
                        'name_om' => 'Laaptoota',
                    ],
                    [
                        'slug' => 'desktops',
                        'name_en' => 'Desktops',
                        'name_am' => 'ዴስክቶፖች',
                        'name_om' => 'Deeskitoopota',
                    ],
                    [
                        'slug' => 'monitors',
                        'name_en' => 'Monitors',
                        'name_am' => 'ሞኒተሮች',
                        'name_om' => 'Monitoorota',
                    ],
                    [
                        'slug' => 'computer-accessories',
                        'name_en' => 'Computer Accessories',
                        'name_am' => 'የኮምፒውተር መለዋወጫዎች',
                        'name_om' => 'Meeshaalee Kompiitaraa',
                    ],
                ],
            ],
            [
                'slug' => 'furniture',
                'name_en' => 'Furniture',
                'name_am' => 'ፈርኒቸር',
                'name_om' => 'Meeshaalee Manaa',
                'children' => [
                    [
                        'slug' => 'sofas-chairs',
                        'name_en' => 'Sofas & Chairs',
                        'name_am' => 'ሶፋዎች እና ወንበሮች',
                        'name_om' => 'Soofaa fi Teessumaa',
                    ],
                    [
                        'slug' => 'tables-desks',
                        'name_en' => 'Tables & Desks',
                        'name_am' => 'ጠረጴዛዎች',
                        'name_om' => 'Xarapheezaawwan',
                    ],
                    [
                        'slug' => 'beds-mattresses',
                        'name_en' => 'Beds & Mattresses',
                        'name_am' => 'አልጋዎች እና ፍራሾች',
                        'name_om' => 'Sireewwan fi Frashii',
                    ],
                    [
                        'slug' => 'storage-shelves',
                        'name_en' => 'Storage & Shelves',
                        'name_am' => 'መደርደሪያዎች',
                        'name_om' => 'Kuusaa fi Shilfii',
                    ],
                ],
            ],
            [
                'slug' => 'home-kitchen',
                'name_en' => 'Home & Kitchen',
                'name_am' => 'ቤት እና ኩሽና',
                'name_om' => 'Manaa fi Kuushinaa',
                'children' => [
                    [
                        'slug' => 'kitchen-appliances',
                        'name_en' => 'Kitchen Appliances',
                        'name_am' => 'የኩሽና እቃዎች',
                        'name_om' => 'Meeshaalee Kuushinaa',
                    ],
                    [
                        'slug' => 'home-appliances',
                        'name_en' => 'Home Appliances',
                        'name_am' => 'የቤት እቃዎች',
                        'name_om' => 'Meeshaalee Manaa Fayyadamoo',
                    ],
                    [
                        'slug' => 'cookware-utensils',
                        'name_en' => 'Cookware & Utensils',
                        'name_am' => 'የማብሰያ እቃዎች',
                        'name_om' => 'Meeshaalee Bilcheessuu',
                    ],
                ],
            ],
            [
                'slug' => 'clothing-fashion',
                'name_en' => 'Clothing & Fashion',
                'name_am' => 'ልብስ እና ፋሽን',
                'name_om' => 'Uffataa fi Faashinii',
                'children' => [
                    [
                        'slug' => 'mens-clothing',
                        'name_en' => "Men's Clothing",
                        'name_am' => 'የወንዶች ልብስ',
                        'name_om' => 'Uffata Dhiiraa',
                    ],
                    [
                        'slug' => 'womens-clothing',
                        'name_en' => "Women's Clothing",
                        'name_am' => 'የሴቶች ልብስ',
                        'name_om' => 'Uffata Dubartii',
                    ],
                    [
                        'slug' => 'shoes',
                        'name_en' => 'Shoes',
                        'name_am' => 'ጫማዎች',
                        'name_om' => 'Kophee',
                    ],
                    [
                        'slug' => 'bags-accessories',
                        'name_en' => 'Bags & Accessories',
                        'name_am' => 'ቦርሳዎች እና መለዋወጫዎች',
                        'name_om' => 'Korojoo fi Meeshaalee Dabalataa',
                    ],
                ],
            ],
            [
                'slug' => 'vehicles',
                'name_en' => 'Vehicles',
                'name_am' => 'ተሽከርካሪዎች',
                'name_om' => 'Konkolaatawwan',
                'children' => [
                    [
                        'slug' => 'cars',
                        'name_en' => 'Cars',
                        'name_am' => 'መኪኖች',
                        'name_om' => 'Mootorsii',
                    ],
                    [
                        'slug' => 'motorcycles',
                        'name_en' => 'Motorcycles',
                        'name_am' => 'ሞተርሳይክሎች',
                        'name_om' => 'Motorsaayikilota',
                    ],
                    [
                        'slug' => 'bicycles',
                        'name_en' => 'Bicycles',
                        'name_am' => 'ብስክሌቶች',
                        'name_om' => 'Bikeelota',
                    ],
                    [
                        'slug' => 'vehicle-parts',
                        'name_en' => 'Vehicle Parts',
                        'name_am' => 'የተሽከርካሪ መለዋወጫዎች',
                        'name_om' => 'Kutaalee Konkolaataa',
                    ],
                ],
            ],
            [
                'slug' => 'property-real-estate',
                'name_en' => 'Property & Real Estate',
                'name_am' => 'ንብረት እና ሪል እስቴት',
                'name_om' => 'Qabeenyaa fi Mana Jireenyaa',
                'children' => [
                    [
                        'slug' => 'houses-for-sale',
                        'name_en' => 'Houses for Sale',
                        'name_am' => 'ለሽያጭ ቤቶች',
                        'name_om' => 'Manneen Gurguramuuf',
                    ],
                    [
                        'slug' => 'houses-for-rent',
                        'name_en' => 'Houses for Rent',
                        'name_am' => 'ለኪራይ ቤቶች',
                        'name_om' => 'Manneen Kireeffamuuf',
                    ],
                    [
                        'slug' => 'land',
                        'name_en' => 'Land',
                        'name_am' => 'መሬት',
                        'name_om' => 'Lafa',
                    ],
                    [
                        'slug' => 'commercial-space',
                        'name_en' => 'Commercial Space',
                        'name_am' => 'የንግድ ቦታ',
                        'name_om' => 'Bakka Daldalaa',
                    ],
                ],
            ],
            [
                'slug' => 'sports-outdoors',
                'name_en' => 'Sports & Outdoors',
                'name_am' => 'ስፖርት እና ከቤት ውጭ',
                'name_om' => 'Ispoortii fi Alatti',
                'children' => [
                    [
                        'slug' => 'fitness-equipment',
                        'name_en' => 'Fitness Equipment',
                        'name_am' => 'የአካል ብቃት እቃዎች',
                        'name_om' => 'Meeshaalee Qaama Qopheessuu',
                    ],
                    [
                        'slug' => 'sports-gear',
                        'name_en' => 'Sports Gear',
                        'name_am' => 'የስፖርት እቃዎች',
                        'name_om' => 'Meeshaalee Ispoortii',
                    ],
                    [
                        'slug' => 'outdoor-camping',
                        'name_en' => 'Outdoor & Camping',
                        'name_am' => 'ከቤት ውጭ እና ካምፒንግ',
                        'name_om' => 'Alatti fi Kaampii',
                    ],
                ],
            ],
            [
                'slug' => 'other-items',
                'name_en' => 'Other Items',
                'name_am' => 'ሌሎች እቃዎች',
                'name_om' => 'Meeshaalee Biroo',
                'children' => [
                    [
                        'slug' => 'books-media',
                        'name_en' => 'Books & Media',
                        'name_am' => 'መጽሐፍት እና ሚዲያ',
                        'name_om' => 'Kitaabota fi Miidiyaa',
                    ],
                    [
                        'slug' => 'toys-kids',
                        'name_en' => 'Toys & Kids',
                        'name_am' => 'መጫወቻዎች እና ህጻናት',
                        'name_om' => 'Taphoota fi Ijoollee',
                    ],
                    [
                        'slug' => 'miscellaneous',
                        'name_en' => 'Miscellaneous',
                        'name_am' => 'የተለያዩ',
                        'name_om' => 'Adda Addaa',
                    ],
                ],
            ],
        ];
    }
}
