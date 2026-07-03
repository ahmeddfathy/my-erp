<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Catalog\Models\Color;
use App\Modules\Catalog\Models\Size;
use App\Modules\Catalog\Models\Product;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // ── Colors ────────────────────────────────────────────────────────────
        $colors = [
            ['name' => 'أسود',   'hex_code' => '#000000'],
            ['name' => 'أبيض',   'hex_code' => '#FFFFFF'],
            ['name' => 'بني',    'hex_code' => '#8B4513'],
            ['name' => 'كحلي',   'hex_code' => '#1B2A4A'],
            ['name' => 'رمادي',  'hex_code' => '#808080'],
            ['name' => 'بيج',    'hex_code' => '#F5F0E8'],
            ['name' => 'أحمر',   'hex_code' => '#CC0000'],
            ['name' => 'كاميل',  'hex_code' => '#C19A6B'],
        ];

        foreach ($colors as $color) {
            Color::firstOrCreate(['name' => $color['name']], ['hex_code' => $color['hex_code'], 'created_by' => 1]);
        }

        // ── Sizes ─────────────────────────────────────────────────────────────
        $sizes = ['38', '39', '40', '41', '42', '43', '44', '45'];
        foreach ($sizes as $size) {
            Size::firstOrCreate(['name' => $size], ['created_by' => 1]);
        }

        // ── Products & Variants ───────────────────────────────────────────────
        $products = [
            [
                'name'        => 'حذاء كلاسيك جلد',
                'description' => 'حذاء رجالي كلاسيك مصنوع من الجلد الطبيعي',
                'sku'         => 'SHOE-CLS-001',
                'variants'    => [
                    ['color' => 'أسود', 'sizes' => ['40', '41', '42', '43'], 'selling_price' => 450, 'cost_price' => 200],
                    ['color' => 'بني',  'sizes' => ['40', '41', '42', '43'], 'selling_price' => 450, 'cost_price' => 200],
                    ['color' => 'كاميل','sizes' => ['41', '42', '43'],       'selling_price' => 480, 'cost_price' => 210],
                ],
            ],
            [
                'name'        => 'حذاء سبورت',
                'description' => 'حذاء رياضي خفيف الوزن مناسب للاستخدام اليومي',
                'sku'         => 'SHOE-SPT-001',
                'variants'    => [
                    ['color' => 'أسود',  'sizes' => ['39', '40', '41', '42', '43', '44'], 'selling_price' => 350, 'cost_price' => 150],
                    ['color' => 'أبيض',  'sizes' => ['39', '40', '41', '42', '43'],       'selling_price' => 350, 'cost_price' => 150],
                    ['color' => 'رمادي', 'sizes' => ['40', '41', '42', '43', '44'],       'selling_price' => 360, 'cost_price' => 155],
                ],
            ],
            [
                'name'        => 'حذاء كاجوال سويدي',
                'description' => 'حذاء كاجوال من الجلد السويدي مريح للاستخدام اليومي',
                'sku'         => 'SHOE-CAS-001',
                'variants'    => [
                    ['color' => 'بيج',   'sizes' => ['40', '41', '42', '43'], 'selling_price' => 380, 'cost_price' => 170],
                    ['color' => 'بني',   'sizes' => ['40', '41', '42'],       'selling_price' => 380, 'cost_price' => 170],
                    ['color' => 'كحلي',  'sizes' => ['41', '42', '43', '44'], 'selling_price' => 390, 'cost_price' => 175],
                ],
            ],
            [
                'name'        => 'بوت شتوي',
                'description' => 'بوت شتوي دافئ مناسب للطقس البارد',
                'sku'         => 'SHOE-BOT-001',
                'variants'    => [
                    ['color' => 'أسود', 'sizes' => ['40', '41', '42', '43', '44'], 'selling_price' => 550, 'cost_price' => 250],
                    ['color' => 'بني',  'sizes' => ['41', '42', '43'],             'selling_price' => 560, 'cost_price' => 255],
                ],
            ],
            [
                'name'        => 'شبشب جلد',
                'description' => 'شبشب جلد طبيعي مريح للمنزل والخروج',
                'sku'         => 'SHOE-SLP-001',
                'variants'    => [
                    ['color' => 'أسود',  'sizes' => ['40', '41', '42', '43', '44', '45'], 'selling_price' => 180, 'cost_price' => 70],
                    ['color' => 'بني',   'sizes' => ['40', '41', '42', '43'],             'selling_price' => 180, 'cost_price' => 70],
                    ['color' => 'كاميل', 'sizes' => ['41', '42', '43', '44'],             'selling_price' => 190, 'cost_price' => 75],
                ],
            ],
        ];

        $colorMap = Color::pluck('id', 'name');
        $sizeMap  = Size::pluck('id', 'name');

        // English abbreviations for SKU generation
        $colorSlug = [
            'أسود'  => 'BLK',
            'أبيض'  => 'WHT',
            'بني'   => 'BRN',
            'كحلي'  => 'NVY',
            'رمادي' => 'GRY',
            'بيج'   => 'BEG',
            'أحمر'  => 'RED',
            'كاميل' => 'CML',
        ];

        foreach ($products as $productData) {
            $product = Product::firstOrCreate(
                ['sku' => $productData['sku']],
                [
                    'name'        => $productData['name'],
                    'description' => $productData['description'],
                    'is_active'   => true,
                    'created_by'  => 1,
                ]
            );

            foreach ($productData['variants'] as $variantGroup) {
                $colorId   = $colorMap[$variantGroup['color']] ?? null;
                $colorCode = $colorSlug[$variantGroup['color']] ?? 'CLR';

                foreach ($variantGroup['sizes'] as $sizeName) {
                    $sizeId = $sizeMap[$sizeName] ?? null;
                    $sku    = $productData['sku'] . '-' . $colorCode . '-' . $sizeName;

                    \App\Modules\Catalog\Models\ProductVariant::firstOrCreate(
                        ['sku' => $sku],
                        [
                            'product_id'    => $product->id,
                            'color_id'      => $colorId,
                            'size_id'       => $sizeId,
                            'selling_price' => $variantGroup['selling_price'],
                            'cost_price'    => $variantGroup['cost_price'],
                            'is_active'     => true,
                            'created_by'    => 1,
                        ]
                    );
                }
            }
        }
    }
}
