<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ArabicCategoryTreeSeeder extends Seeder
{
    /**
     * Canonical bilingual category tree: 15 parent categories + 79 subcategories = 94 total.
     * Shared with `php artisan muqtarin:generate-category-images` so every seeded category
     * maps 1-to-1 to `public/assets/categories/<slug>.svg`.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            [
                'slug' => 'electronics',
                'en' => 'Electronics & Smart Devices',
                'ar' => 'الإلكترونيات والأجهزة الذكية',
                'palette' => ['#0F4C3A', '#10B981', '#D1FAE5'],
                'icon' => 'circuit',
                'children' => [
                    ['slug' => 'smartphones', 'en' => 'Smartphones', 'ar' => 'الهواتف الذكية', 'icon' => 'phone'],
                    ['slug' => 'laptops-computers', 'en' => 'Laptops & Computers', 'ar' => 'اللابتوب والكمبيوتر', 'icon' => 'laptop'],
                    ['slug' => 'tablets-ereaders', 'en' => 'Tablets & E-Readers', 'ar' => 'الأجهزة اللوحية', 'icon' => 'tablet'],
                    ['slug' => 'audio-headphones', 'en' => 'Audio & Headphones', 'ar' => 'سماعات وصوتيات', 'icon' => 'headphones'],
                    ['slug' => 'smart-watches-wearables', 'en' => 'Smart Watches & Wearables', 'ar' => 'ساعات ذكية وأجهزة قابلة للارتداء', 'icon' => 'watch'],
                    ['slug' => 'cameras-gaming', 'en' => 'Cameras & Gaming', 'ar' => 'كاميرات وألعاب فيديو', 'icon' => 'gamepad'],
                ],
            ],
            [
                'slug' => 'fashion-apparel',
                'en' => 'Fashion & Apparel',
                'ar' => 'الأزياء والملابس',
                'palette' => ['#1E3A5F', '#3B82F6', '#DBEAFE'],
                'icon' => 'shirt',
                'children' => [
                    ['slug' => 'mens-fashion', 'en' => "Men's Fashion", 'ar' => 'أزياء رجالية', 'icon' => 'shirt'],
                    ['slug' => 'womens-fashion', 'en' => "Women's Fashion", 'ar' => 'أزياء نسائية', 'icon' => 'dress'],
                    ['slug' => 'kids-fashion', 'en' => "Kids' Fashion", 'ar' => 'أزياء أطفال', 'icon' => 'star'],
                    ['slug' => 'modest-abayas', 'en' => 'Modest & Abayas', 'ar' => 'عبايات وملابس محتشمة', 'icon' => 'sparkle'],
                    ['slug' => 'shoes-footwear', 'en' => 'Shoes & Footwear', 'ar' => 'أحذية رياضية وكلاسيك', 'icon' => 'shoe'],
                    ['slug' => 'bags-luggage', 'en' => 'Bags & Luggage', 'ar' => 'شنط وحقائب سفر', 'icon' => 'bag'],
                ],
            ],
            [
                'slug' => 'home-kitchen',
                'en' => 'Home & Kitchen',
                'ar' => 'المنزل والمطبخ',
                'palette' => ['#7C2D12', '#F97316', '#FFEDD5'],
                'icon' => 'home',
                'children' => [
                    ['slug' => 'kitchen-appliances', 'en' => 'Kitchen Appliances', 'ar' => 'أجهزة المطبخ الكهربائية', 'icon' => 'appliance'],
                    ['slug' => 'cookware-dining', 'en' => 'Cookware & Dining', 'ar' => 'أدوات الطهي والمائدة', 'icon' => 'utensils'],
                    ['slug' => 'home-appliances', 'en' => 'Large Home Appliances', 'ar' => 'الأجهزة المنزلية الكبيرة', 'icon' => 'cube'],
                    ['slug' => 'coffee-tea-makers', 'en' => 'Coffee & Tea Makers', 'ar' => 'ماكينات القهوة والشاي', 'icon' => 'cup'],
                    ['slug' => 'home-storage-organization', 'en' => 'Storage & Organization', 'ar' => 'تنظيم وترتيب المنزل', 'icon' => 'box'],
                    ['slug' => 'bedding-bath', 'en' => 'Bedding & Bath', 'ar' => 'مفروشات ومستلزمات الحمام', 'icon' => 'bed'],
                ],
            ],
            [
                'slug' => 'beauty-personal-care',
                'en' => 'Beauty & Personal Care',
                'ar' => 'الجمال والعناية الشخصية',
                'palette' => ['#831843', '#EC4899', '#FCE7F3'],
                'icon' => 'sparkle',
                'children' => [
                    ['slug' => 'skincare', 'en' => 'Skincare', 'ar' => 'العناية بالبشرة', 'icon' => 'droplet'],
                    ['slug' => 'haircare', 'en' => 'Haircare', 'ar' => 'العناية بالشعر', 'icon' => 'leaf'],
                    ['slug' => 'makeup-cosmetics', 'en' => 'Makeup & Cosmetics', 'ar' => 'المكياج ومستحضرات التجميل', 'icon' => 'palette'],
                    ['slug' => 'fragrances-oud', 'en' => 'Fragrances & Oud', 'ar' => 'العطور والعود', 'icon' => 'bottle'],
                    ['slug' => 'mens-grooming', 'en' => "Men's Grooming", 'ar' => 'العناية الشخصية للرجال', 'icon' => 'scissors'],
                    ['slug' => 'bath-body', 'en' => 'Bath & Body', 'ar' => 'العناية بالجسم والاستحمام', 'icon' => 'droplet'],
                ],
            ],
            [
                'slug' => 'sports-outdoors',
                'en' => 'Sports & Fitness',
                'ar' => 'الرياضة واللياقة البدنية',
                'palette' => ['#14532D', '#22C55E', '#DCFCE7'],
                'icon' => 'dumbbell',
                'children' => [
                    ['slug' => 'fitness-gym-equipment', 'en' => 'Fitness & Gym Equipment', 'ar' => 'أجهزة ومعدات اللياقة', 'icon' => 'dumbbell'],
                    ['slug' => 'sportswear-activewear', 'en' => 'Sportswear & Activewear', 'ar' => 'ملابس رياضية', 'icon' => 'shirt'],
                    ['slug' => 'cycling-scooters', 'en' => 'Cycling & Scooters', 'ar' => 'دراجات وسكوترات', 'icon' => 'bike'],
                    ['slug' => 'camping-outdoor', 'en' => 'Camping & Outdoor', 'ar' => 'التخييم والرحلات', 'icon' => 'tent'],
                    ['slug' => 'team-sports', 'en' => 'Team Sports', 'ar' => 'كرة القدم والرياضات الجماعية', 'icon' => 'ball'],
                ],
            ],
            [
                'slug' => 'books-stationery',
                'en' => 'Books & Stationery',
                'ar' => 'الكتب والقرطاسية',
                'palette' => ['#312E81', '#6366F1', '#E0E7FF'],
                'icon' => 'book',
                'children' => [
                    ['slug' => 'arabic-books', 'en' => 'Arabic Books & Novels', 'ar' => 'كتب عربية وروايات', 'icon' => 'book'],
                    ['slug' => 'business-self-development', 'en' => 'Business & Self-Development', 'ar' => 'تطوير الذات والأعمال', 'icon' => 'bulb'],
                    ['slug' => 'school-supplies', 'en' => 'School & University Supplies', 'ar' => 'مستلزمات المدارس والجامعات', 'icon' => 'pencil'],
                    ['slug' => 'office-supplies', 'en' => 'Office Supplies', 'ar' => 'أدوات مكتبية', 'icon' => 'folder'],
                    ['slug' => 'art-craft-supplies', 'en' => 'Art & Craft Supplies', 'ar' => 'أدوات الرسم والفنون', 'icon' => 'palette'],
                ],
            ],
            [
                'slug' => 'toys-baby-kids',
                'en' => 'Toys & Baby Care',
                'ar' => 'الألعاب ومستلزمات الأطفال',
                'palette' => ['#92400E', '#F59E0B', '#FEF3C7'],
                'icon' => 'puzzle',
                'children' => [
                    ['slug' => 'baby-gear-strollers', 'en' => 'Baby Gear & Strollers', 'ar' => 'عربيات وكراسي أطفال', 'icon' => 'stroller'],
                    ['slug' => 'baby-care-feeding', 'en' => 'Baby Care & Feeding', 'ar' => 'العناية بالرضع والتغذية', 'icon' => 'bottle'],
                    ['slug' => 'educational-toys', 'en' => 'Educational Toys', 'ar' => 'ألعاب تعليمية وتنمية ذكاء', 'icon' => 'bulb'],
                    ['slug' => 'dolls-action-figures', 'en' => 'Dolls & Action Figures', 'ar' => 'دمى ومجسمات', 'icon' => 'star'],
                    ['slug' => 'board-games-puzzles', 'en' => 'Board Games & Puzzles', 'ar' => 'ألعاب لوحية وبازل', 'icon' => 'puzzle'],
                ],
            ],
            [
                'slug' => 'automotive',
                'en' => 'Automotive & Accessories',
                'ar' => 'السيارات ومستلزماتها',
                'palette' => ['#1F2937', '#64748B', '#E2E8F0'],
                'icon' => 'car',
                'children' => [
                    ['slug' => 'car-electronics', 'en' => 'Car Electronics & Screens', 'ar' => 'إلكترونيات وشاشات السيارات', 'icon' => 'circuit'],
                    ['slug' => 'car-care-cleaning', 'en' => 'Car Care & Cleaning', 'ar' => 'العناية وتنظيف السيارات', 'icon' => 'droplet'],
                    ['slug' => 'car-accessories', 'en' => 'Car Accessories', 'ar' => 'إكسسوارات السيارات', 'icon' => 'car'],
                    ['slug' => 'oils-spare-parts', 'en' => 'Oils & Spare Parts', 'ar' => 'زيوت وقطع غيار', 'icon' => 'wrench'],
                    ['slug' => 'motorcycle-gear', 'en' => 'Motorcycle Gear', 'ar' => 'مستلزمات الدراجات النارية', 'icon' => 'bike'],
                ],
            ],
            [
                'slug' => 'health-wellness',
                'en' => 'Health & Wellness',
                'ar' => 'الصحة والعافية',
                'palette' => ['#115E59', '#14B8A6', '#CCFBF1'],
                'icon' => 'heart',
                'children' => [
                    ['slug' => 'vitamins-supplements', 'en' => 'Vitamins & Supplements', 'ar' => 'فيتامينات ومكملات غذائية', 'icon' => 'capsule'],
                    ['slug' => 'medical-devices', 'en' => 'Home Medical Devices', 'ar' => 'أجهزة طبية منزلية', 'icon' => 'heart'],
                    ['slug' => 'nutrition-protein', 'en' => 'Sports Nutrition & Protein', 'ar' => 'تغذية رياضية وبروتين', 'icon' => 'dumbbell'],
                    ['slug' => 'first-aid-care', 'en' => 'First Aid & Care', 'ar' => 'إسعافات أولية وعناية', 'icon' => 'shield'],
                    ['slug' => 'optical-eyecare', 'en' => 'Optical & Eye Care', 'ar' => 'نظارات طبية وعدسات', 'icon' => 'glasses'],
                ],
            ],
            [
                'slug' => 'groceries-supermarket',
                'en' => 'Groceries & Supermarket',
                'ar' => 'البقالة والسوبر ماركت',
                'palette' => ['#365314', '#84CC16', '#ECFCCB'],
                'icon' => 'basket',
                'children' => [
                    ['slug' => 'beverages-coffee', 'en' => 'Beverages, Coffee & Tea', 'ar' => 'مشروبات وقهوة وشاي', 'icon' => 'cup'],
                    ['slug' => 'snacks-chocolates', 'en' => 'Snacks & Chocolates', 'ar' => 'سناكس وشوكولاتة', 'icon' => 'star'],
                    ['slug' => 'pantry-cooking-essentials', 'en' => 'Pantry & Cooking Essentials', 'ar' => 'أساسيات الطبخ والتموين', 'icon' => 'basket'],
                    ['slug' => 'organic-healthy-food', 'en' => 'Organic & Healthy Food', 'ar' => 'أغذية صحية وعضوية', 'icon' => 'leaf'],
                    ['slug' => 'household-cleaning', 'en' => 'Household & Cleaning', 'ar' => 'منظفات ومستلزمات منزلية', 'icon' => 'sparkle'],
                ],
            ],
            [
                'slug' => 'jewelry-watches',
                'en' => 'Jewelry & Watches',
                'ar' => 'المجوهرات والساعات',
                'palette' => ['#78350F', '#D97706', '#FEF3C7'],
                'icon' => 'gem',
                'children' => [
                    ['slug' => 'luxury-classic-watches', 'en' => 'Luxury & Classic Watches', 'ar' => 'ساعات كلاسيكية وفاخرة', 'icon' => 'watch'],
                    ['slug' => 'gold-silver-jewelry', 'en' => 'Gold & Silver Jewelry', 'ar' => 'مجوهرات ذهب وفضة', 'icon' => 'gem'],
                    ['slug' => 'fashion-accessories', 'en' => 'Everyday Accessories', 'ar' => 'إكسسوارات يومية', 'icon' => 'sparkle'],
                    ['slug' => 'sunglasses-eyewear', 'en' => 'Sunglasses & Eyewear', 'ar' => 'نظارات شمسية', 'icon' => 'glasses'],
                    ['slug' => 'gifts-sets', 'en' => 'Luxury Gift Sets', 'ar' => 'هدايا وأطقم فاخرة', 'icon' => 'gift'],
                ],
            ],
            [
                'slug' => 'furniture-decor',
                'en' => 'Furniture & Decor',
                'ar' => 'الأثاث والديكور',
                'palette' => ['#44403C', '#A8A29E', '#F5F5F4'],
                'icon' => 'sofa',
                'children' => [
                    ['slug' => 'living-room-furniture', 'en' => 'Living Room Furniture', 'ar' => 'أثاث غرف المعيشة', 'icon' => 'sofa'],
                    ['slug' => 'bedroom-furniture', 'en' => 'Bedroom Furniture', 'ar' => 'أثاث غرف النوم', 'icon' => 'bed'],
                    ['slug' => 'office-furniture', 'en' => 'Office Desks & Chairs', 'ar' => 'مكاتب وكراسي عمل', 'icon' => 'chair'],
                    ['slug' => 'lighting-lamps', 'en' => 'Lighting & Lamps', 'ar' => 'إضاءة ونجف وأباجورات', 'icon' => 'bulb'],
                    ['slug' => 'wall-art-decor', 'en' => 'Wall Art, Rugs & Decor', 'ar' => 'ديكور وتحف وسجاد', 'icon' => 'frame'],
                ],
            ],
            [
                'slug' => 'software-digital-cards',
                'en' => 'Software & Digital Cards',
                'ar' => 'البرمجيات والبطاقات الرقمية',
                'palette' => ['#0B253A', '#06B6D4', '#CFFAFE'],
                'icon' => 'card',
                'children' => [
                    ['slug' => 'gift-cards-vouchers', 'en' => 'Gift Cards & Vouchers', 'ar' => 'بطاقات الهدايا والشحن', 'icon' => 'gift'],
                    ['slug' => 'gaming-topups', 'en' => 'Gaming Top-Ups & Codes', 'ar' => 'شحن الألعاب والعملات الرقمية', 'icon' => 'gamepad'],
                    ['slug' => 'software-licenses', 'en' => 'Software & OS Licenses', 'ar' => 'تراخيص البرامج والأنظمة', 'icon' => 'key'],
                    ['slug' => 'subscriptions-streaming', 'en' => 'App & Streaming Subscriptions', 'ar' => 'اشتراكات التطبيقات والبث', 'icon' => 'play'],
                    ['slug' => 'ebooks-courses', 'en' => 'E-Books & Digital Courses', 'ar' => 'كتب إلكترونية ودورات رقمية', 'icon' => 'book'],
                ],
            ],
            [
                'slug' => 'pet-supplies',
                'en' => 'Pet Supplies',
                'ar' => 'مستلزمات الحيوانات الأليفة',
                'palette' => ['#581C87', '#A855F7', '#F3E8FF'],
                'icon' => 'paw',
                'children' => [
                    ['slug' => 'cat-food-supplies', 'en' => 'Cat Food & Supplies', 'ar' => 'طعام ومستلزمات القطط', 'icon' => 'paw'],
                    ['slug' => 'dog-food-supplies', 'en' => 'Dog Food & Supplies', 'ar' => 'طعام ومستلزمات الكلاب', 'icon' => 'paw'],
                    ['slug' => 'birds-fish-care', 'en' => 'Birds & Aquarium Care', 'ar' => 'الطيور وأسماك الزينة', 'icon' => 'leaf'],
                    ['slug' => 'pet-grooming-health', 'en' => 'Pet Grooming & Health', 'ar' => 'نظافة وصحة الحيوانات', 'icon' => 'heart'],
                    ['slug' => 'pet-beds-toys', 'en' => 'Pet Beds & Toys', 'ar' => 'أسرة وألعاب الحيوانات', 'icon' => 'home'],
                ],
            ],
            [
                'slug' => 'industrial-tools',
                'en' => 'Industrial & DIY Tools',
                'ar' => 'العدد والأدوات الصناعية',
                'palette' => ['#7F1D1D', '#EF4444', '#FEE2E2'],
                'icon' => 'wrench',
                'children' => [
                    ['slug' => 'power-tools', 'en' => 'Power Tools & Drills', 'ar' => 'عدد كهربائية ومثاقيب', 'icon' => 'bolt'],
                    ['slug' => 'hand-tools', 'en' => 'Hand Tools & Toolboxes', 'ar' => 'عدد يدوية وصناديق أدوات', 'icon' => 'wrench'],
                    ['slug' => 'electrical-smart-home', 'en' => 'Electrical & Smart Home', 'ar' => 'مستلزمات كهرباء ومنزل ذكي', 'icon' => 'circuit'],
                    ['slug' => 'plumbing-hardware', 'en' => 'Plumbing, Locks & Security', 'ar' => 'سباكة وأقفال وأمن', 'icon' => 'shield'],
                    ['slug' => 'garden-outdoor-tools', 'en' => 'Garden & Irrigation Tools', 'ar' => 'أدوات الحدائق والري', 'icon' => 'leaf'],
                ],
            ],
        ];
    }

    /**
     * Flatten all 94 category definitions with resolved parent slug, palette, and image relative path.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function flattened(): array
    {
        $items = [];
        $order = 1;

        foreach (self::definitions() as $parent) {
            $palette = $parent['palette'];
            $items[] = [
                'slug' => $parent['slug'],
                'parent_slug' => null,
                'en' => $parent['en'],
                'ar' => $parent['ar'],
                'palette' => $palette,
                'icon' => $parent['icon'],
                'image' => 'assets/categories/' . $parent['slug'] . '.svg',
                'row_order' => $order++,
            ];

            foreach ($parent['children'] as $child) {
                $items[] = [
                    'slug' => $child['slug'],
                    'parent_slug' => $parent['slug'],
                    'en' => $child['en'],
                    'ar' => $child['ar'],
                    'palette' => $palette,
                    'icon' => $child['icon'] ?? $parent['icon'],
                    'image' => 'assets/categories/' . $child['slug'] . '.svg',
                    'row_order' => $order++,
                ];
            }
        }

        return $items;
    }

    /**
     * Parent slugs seeded into the Digital Store (`muqtarin-digital`).
     *
     * @var array<int, string>
     */
    public const DIGITAL_STORE_PARENT_SLUGS = [
        'software-digital-cards',
        'books-stationery',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $now = now();
        $stores = $this->resolveTargetStores();
        $hasAffiliateCols = Schema::hasColumn('categories', 'is_in_affiliate');
        $hasClicksCol = Schema::hasColumn('categories', 'clicks');

        foreach ($stores as $store) {
            $storeId = (int) $store['id'];
            $isDigitalStore = ($store['slug'] ?? '') === 'muqtarin-digital';
            $items = $isDigitalStore ? $this->digitalFlattened() : self::flattened();
            $parentIdsBySlug = [];

            foreach ($items as $item) {
                $parentId = 0;
                if ($item['parent_slug'] !== null) {
                    $parentId = $parentIdsBySlug[$item['parent_slug']] ?? 0;
                }

                $encodedName = json_encode([
                    'en' => $item['en'],
                    'ar' => $item['ar'],
                ], JSON_UNESCAPED_UNICODE);

                $payload = [
                    'store_id' => $storeId,
                    'name' => $encodedName,
                    'parent_id' => $parentId,
                    'slug' => $item['slug'],
                    'image' => $item['image'],
                    'banner' => $item['image'],
                    'style' => 'style_1',
                    'row_order' => $item['row_order'],
                    'status' => 1,
                    'updated_at' => $now,
                ];

                if ($hasAffiliateCols) {
                    $payload['affiliate_commission'] = 0;
                    $payload['is_in_affiliate'] = 0;
                }

                $existing = DB::table('categories')
                    ->where('slug', $item['slug'])
                    ->where('store_id', $storeId)
                    ->first();

                if ($existing) {
                    DB::table('categories')
                        ->where('id', $existing->id)
                        ->update($payload);
                    $id = (int) $existing->id;
                } else {
                    if ($hasClicksCol) {
                        $payload['clicks'] = 0;
                    }
                    $payload['created_at'] = $now;
                    $id = (int) DB::table('categories')->insertGetId($payload);
                }

                if ($item['parent_slug'] === null) {
                    $parentIdsBySlug[$item['slug']] = $id;
                }
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function digitalFlattened(): array
    {
        return array_values(array_filter(
            self::flattened(),
            static function (array $item): bool {
                if ($item['parent_slug'] === null) {
                    return in_array($item['slug'], self::DIGITAL_STORE_PARENT_SLUGS, true);
                }

                return in_array($item['parent_slug'], self::DIGITAL_STORE_PARENT_SLUGS, true);
            }
        ));
    }

    /**
     * @return array<int, array{id: int, slug: string|null}>
     */
    private function resolveTargetStores(): array
    {
        if (Schema::hasTable('stores')) {
            $hasSlug = Schema::hasColumn('stores', 'slug');
            $hasStatus = Schema::hasColumn('stores', 'status');

            $query = DB::table('stores')->orderByDesc('is_default_store')->orderBy('id');
            if ($hasStatus) {
                $query->where('status', 1);
            }

            $rows = $query->get($hasSlug ? ['id', 'slug'] : ['id']);
            if ($rows->isNotEmpty()) {
                return $rows->map(static fn ($row): array => [
                    'id' => (int) $row->id,
                    'slug' => $hasSlug ? ($row->slug ?? null) : null,
                ])->all();
            }
        }

        return [['id' => 1, 'slug' => null]];
    }
}
