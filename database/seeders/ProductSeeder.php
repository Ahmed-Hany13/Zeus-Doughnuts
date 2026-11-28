<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */    public function run(): void
    {
        $this->generateSvgAssets();

        // 1. Classic Category
        $glazed = Product::updateOrCreate(
            ['slug' => 'traditional-glazed'],
            [
                'name' => 'Traditional Glazed',
                'description' => 'Our legendary honey-vanilla translucent glaze dipped warm over a melt-in-your-mouth golden brioche ring.',
                'image' => 'images/products/Chocolat-Cup.jpeg',
                'category' => 'classic',
                'price' => 2.75,
                'stock' => 50,
                'is_active' => true,
                'is_featured' => true,
            ]
        );

        $pinkBerry = Product::updateOrCreate(
            ['slug' => 'zeus-signature-pink-berry'],
            [
                'name' => 'Zeus Pink Berry',
                'description' => 'Our signature strawberry and wild raspberry glaze on brioche, crowned with festive sprinkles.',
                'image' => 'images/products/zeus-pink-berry.svg',
                'category' => 'classic',
                'price' => 3.50,
                'stock' => 50,
                'is_active' => true,
                'is_featured' => true,
            ]
        );

        $oldFashioned = Product::updateOrCreate(
            ['slug' => 'old-fashioned-buttermilk'],
            [
                'name' => 'Kinder Doughnut',
                'description' => 'Craggy, crunchy edges with a moist buttermilk interior, kissed with pure vanilla bean sugar glaze.',
                'image' => 'images/products/Kinder.jpeg',
                'category' => 'classic',
                'price' => 2.95,
                'stock' => 40,
                'is_active' => true,
                'is_featured' => false,
            ]
        );

        $cinnamonSugar = Product::updateOrCreate(
            ['slug' => 'cinnamon-sugar-twist'],
            [
                'name' => 'Poston Cream',
                'description' => 'Rolled in freshly ground Ceylon cinnamon and caramelized cane sugar for a cozy, aromatic crunch.',
                'image' => 'images/products/Poston-Cream.jpeg',
                'category' => 'classic',
                'price' => 2.85,
                'stock' => 45,
                'is_active' => true,
                'is_featured' => false,
            ]
        );

        $honeyDip = Product::updateOrCreate(
            ['slug' => 'honey-dip-delight'],
            [
                'name' => 'Blueberry',
                'description' => 'Infused with fragrant thyme honey and a hint of Mediterranean orange blossom water.',
                'image' => 'images/products/Blueberry.jpg',
                'category' => 'classic',
                'price' => 2.75,
                'stock' => 35,
                'is_active' => true,
                'is_featured' => false,
            ]
        );

        // 2. Filled Category
        $bostonCreme = Product::updateOrCreate(
            ['slug' => 'mount-olympus-boston-creme'],
            [
                'name' => 'Mount Olympus Boston Creme',
                'description' => 'Stuffed to bursting with silky vanilla bean custard and crowned with rich Belgian dark chocolate ganache.',
                'image' => 'images/products/boston-creme.svg',
                'category' => 'filled',
                'price' => 3.75,
                'stock' => 50,
                'is_active' => true,
                'is_featured' => true,
            ]
        );

        $bavarianBerry = Product::updateOrCreate(
            ['slug' => 'bavarian-berry-kiss'],
            [
                'name' => 'Bavarian Berry Kiss',
                'description' => 'Lush wild blackberry and raspberry compote paired with whipped sweet cream, dusted with powdered sugar.',
                'image' => 'images/products/bavarian-berry.svg',
                'category' => 'filled',
                'price' => 3.85,
                'stock' => 45,
                'is_active' => true,
                'is_featured' => true,
            ]
        );

        $nutellaDream = Product::updateOrCreate(
            ['slug' => 'nutella-hazelnut-dream'],
            [
                'name' => 'Nutella Hazelnut Dream',
                'description' => 'Piped full of warm roasted hazelnut cocoa cream and topped with roasted crushed hazelnuts.',
                'image' => 'images/products/nutella-dream.svg',
                'category' => 'filled',
                'price' => 4.25,
                'stock' => 40,
                'is_active' => true,
                'is_featured' => false,
            ]
        );

        $pistachio = Product::updateOrCreate(
            ['slug' => 'pistachio-custard-delight'],
            [
                'name' => 'Aegina Pistachio Custard',
                'description' => 'Filled with roasted Greek pistachio diplomat cream, finished with crushed emerald pistachios.',
                'image' => 'images/products/pistachio-custard.svg',
                'category' => 'filled',
                'price' => 4.50,
                'stock' => 30,
                'is_active' => true,
                'is_featured' => false,
            ]
        );


        // 7. Boxes Category (Fixed pre-built boxes, stock = null!)
        $boxTrio = Product::updateOrCreate(
            ['slug' => 'heras-berry-trio-box-of-3'],
            [
                'name' => 'Hera’s Berry Trio (Box of 3)',
                'description' => 'A sweet fruity trio featuring 2x Zeus Pink Berry Sprinkle and 1x Bavarian Berry Kiss.',
                'image' => 'images/products/box-berry-3.svg',
                'category' => 'boxes',
                'price' => 10.50,
                'stock' => null,
                'is_active' => true,
                'is_featured' => true,
            ]
        );
        $boxTrio->items()->sync([
            $bavarianBerry->id => ['quantity' => 1],
        ]);

        $boxSix = Product::updateOrCreate(
            ['slug' => 'zeus-signature-6-pack'],
            [
                'name' => 'Zeus Signature 6-Pack',
                'description' => 'Our ultimate half-dozen best-sellers: 2x Zeus Pink Berry, 2x Boston Creme, 1x White Choco Glazed, 1x Mix Chocolate Sprinkles.',
                'image' => 'images/products/box-signature-6.svg',
                'category' => 'boxes',
                'price' => 18.99,
                'stock' => null,
                'is_active' => true,
                'is_featured' => true,
            ]
        );
        $boxSix->items()->sync([
            $bostonCreme->id => ['quantity' => 2],
        ]);

        $boxTwelve = Product::updateOrCreate(
            ['slug' => 'olympus-divine-dozen'],
            [
                'name' => 'Olympus Divine Dozen (Box of 12)',
                'description' => 'The grand banquet! 3x Zeus Pink Berry, 3x Boston Creme, 2x Traditional Glazed, 2x Mix Chocolate Sprinkles, 2x Bavarian Berry Kiss.',
                'image' => 'images/products/box-olympus-12.svg',
                'category' => 'boxes',
                'price' => 34.99,
                'stock' => null,
                'is_active' => true,
                'is_featured' => true,
            ]
        );
        $boxTwelve->items()->sync([
            $bostonCreme->id => ['quantity' => 3],
            $glazed->id => ['quantity' => 2],
            $bavarianBerry->id => ['quantity' => 2],
        ]);

        // 8. Cookies Category
        Product::updateOrCreate(
            ['slug' => 'zeus-chocolate-chip-cookie'],
            [
                'name' => 'Olympus Chocolate Chip Cookie',
                'description' => 'A golden-baked butter cookie loaded with Belgian chocolate chips and a touch of Greek honey.',
                'image' => 'images/products/zeus-chocolate-chip-cookie.svg',
                'category' => 'cookies',
                'price' => 3.25,
                'stock' => 36,
                'is_active' => true,
                'is_featured' => false,
            ]
        );

        Product::updateOrCreate(
            ['slug' => 'double-chocolate-sea-salt-cookie'],
            [
                'name' => 'Double Chocolate Sea Salt Cookie',
                'description' => 'A rich cocoa cookie filled with dark chocolate chunks and finished with a pinch of flaky sea salt.',
                'image' => 'images/products/double-chocolate-sea-salt-cookie.svg',
                'category' => 'cookies',
                'price' => 3.75,
                'stock' => 30,
                'is_active' => true,
                'is_featured' => false,
            ]
        );

        // 9. Seed Coupons
        Coupon::updateOrCreate(
            ['code' => 'ZEUS10'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_order_amount' => 15.00,
                'max_uses' => 1000,
                'used_count' => 14,
                'is_active' => true,
            ]
        );

        Coupon::updateOrCreate(
            ['code' => 'SWEET20'],
            [
                'type' => 'percent',
                'value' => 20,
                'min_order_amount' => 30.00,
                'max_uses' => 500,
                'used_count' => 6,
                'is_active' => true,
            ]
        );

        Coupon::updateOrCreate(
            ['code' => 'FREE5'],
            [
                'type' => 'fixed',
                'value' => 5.00,
                'min_order_amount' => 25.00,
                'max_uses' => 250,
                'used_count' => 3,
                'is_active' => true,
            ]
        );

        // 10. Seed Testimonials & Reviews
        $user = User::first();
        if ($user) {
            Review::updateOrCreate(
                ['user_id' => $user->id, 'product_id' =>  $bostonCreme->id],
                [
                    'rating' => 5,
                    'comment' => 'Hands down the most delicious pink doughnut I have ever tasted! The berry glaze has real fruit tang and the dough is so pillowy soft.',
                    'is_approved' => true,
                ]
            );

            Review::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $bostonCreme->id],
                [
                    'rating' => 5,
                    'comment' => 'The custard inside the Boston Creme is gourmet pastry chef level. Packed full and chocolate on top is decadent.',
                    'is_approved' => true,
                ]
            );

            Review::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $boxSix->id],
                [
                    'rating' => 5,
                    'comment' => 'Ordered the 6-pack for the office and it was gone in 5 minutes! Super fast delivery, arriving warm and fresh.',
                    'is_approved' => true,
                ]
            );
        }
    }

    /**
     * Generate appealing SVG illustrations for the doughnuts and boxes.
     */
    protected function generateSvgAssets(): void
    {
        $dir = public_path('images/products');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $items = [
            'classic-glazed.svg' => $this->svgDonut('#E8A766', '#F5E6CC', '#D9822B', false, []),
            'old-fashioned.svg' => $this->svgDonut('#D48946', '#FAF0DD', '#B26725', false, []),
            'cinnamon-sugar.svg' => $this->svgDonut('#C97B34', '#E3A857', '#9C5819', false, ['sugar' => true]),
            'honey-dip.svg' => $this->svgDonut('#E5983A', '#FFF3DB', '#B86C14', false, []),
            'boston-creme.svg' => $this->svgFilledDonut('#2E1810', '#1C0D07', '#422416'),
            'bavarian-berry.svg' => $this->svgFilledDonut('#C0395D', '#8C1C3A', '#D9587B', true),
            'nutella-dream.svg' => $this->svgFilledDonut('#3B1F13', '#241008', '#542E1D'),
            'pistachio-custard.svg' => $this->svgFilledDonut('#7FA876', '#5E8755', '#98C48F'),
            'zeus-pink-berry.svg' => $this->svgDonut('#E89F67', '#C0395D', '#D47E3D', true, ['sprinkles' => true, 'berry' => true]),
            'white-choco-glazed.svg' => $this->svgDonut('#E2985B', '#FFF9E8', '#CF7F3C', true, ['crumbs' => true]),
            'choco-sprinkles.svg' => $this->svgDonut('#DF9355', '#3A1E14', '#C97733', true, ['sprinkles' => true]),
            'caramel-drizzle.svg' => $this->svgDonut('#E09658', '#E18441', '#C77531', true, ['drizzle' => true]),
            'vegan-fritter.svg' => $this->svgFritter(),
            'vegan-maple.svg' => $this->svgDonut('#D6894A', '#C87834', '#B06527', true, ['nuts' => true]),
            'olympian-gold.svg' => $this->svgDonut('#E69F65', '#F4B831', '#D4813F', true, ['gold' => true]),
            'spiced-pumpkin.svg' => $this->svgDonut('#D67F3D', '#E18441', '#B55E22', true, ['spice' => true]),
            'cold-brew.svg' => $this->svgDrink('#1A0F0A', '#4A2B18'),
            'iced-matcha.svg' => $this->svgDrink('#6B9362', '#C0395D'),
            'greek-tea.svg' => $this->svgDrink('#C8974A', '#E8C57A'),
            'caramel-shake.svg' => $this->svgDrink('#E5C49F', '#E18441'),
            'box-berry-3.svg' => $this->svgBox(3, '#FCE8EF', '#C0395D'),
            'box-signature-6.svg' => $this->svgBox(6, '#FAF5DC', '#E18441'),
            'box-olympus-12.svg' => $this->svgBox(12, '#FAF5DC', '#C0395D'),
            'zeus-chocolate-chip-cookie.svg' => $this->svgCookie('#E4B66F', '#4A2A18'),
            'double-chocolate-sea-salt-cookie.svg' => $this->svgCookie('#9B5B3F', '#3E221A'),
        ];

        foreach ($items as $file => $content) {
            File::put($dir . '/' . $file, $content);
        }
    }

    protected function svgDonut($doughColor, $glazeColor, $shadowColor, $hasGlaze = true, $decorations = []): string
    {
        $sprinklesSvg = '';
        if (! empty($decorations['sprinkles'])) {
            $colors = ['#F4B831', '#5E9E63', '#FFFDF5', '#E18441', '#38BDF8'];
            $positions = [
                [110, 60, -30], [140, 50, 15], [170, 55, 45], [195, 80, -20],
                [210, 115, 60], [215, 150, -40], [205, 185, 30], [180, 215, -15],
                [145, 225, 40], [110, 220, -50], [80, 195, 20], [60, 160, -35],
                [55, 120, 45], [75, 85, -15], [95, 75, 25], [185, 105, -60],
                [190, 160, 45], [160, 205, -25], [90, 175, 35], [70, 135, -45]
            ];
            foreach ($positions as $i => $pos) {
                $color = $colors[$i % count($colors)];
                $sprinklesSvg .= "<rect x='{$pos[0]}' y='{$pos[1]}' width='14' height='6' rx='3' fill='{$color}' transform='rotate({$pos[2]} {$pos[0]} {$pos[1]})' filter='drop-shadow(0 1px 1px rgba(0,0,0,0.15))' />";
            }
        }

        $crumbsSvg = '';
        if (! empty($decorations['crumbs'])) {
            for ($k = 0; $k < 18; $k++) {
                $angle = ($k / 18) * 2 * M_PI;
                $rad = 75 + ($k % 3) * 10;
                $cx = 140 + cos($angle) * $rad;
                $cy = 140 + sin($angle) * $rad;
                $crumbsSvg .= "<circle cx='{$cx}' cy='{$cy}' r='3' fill='#5C3A21' opacity='0.75' />";
            }
        }

        return <<<SVG
<svg viewBox="0 0 280 280" fill="none" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <radialGradient id="doughGrad" cx="40%" cy="35%" r="65%">
            <stop offset="0%" stop-color="{$doughColor}" />
            <stop offset="100%" stop-color="{$shadowColor}" />
        </radialGradient>
        <radialGradient id="glazeGrad" cx="35%" cy="30%" r="70%">
            <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.25" />
            <stop offset="40%" stop-color="{$glazeColor}" />
            <stop offset="100%" stop-color="{$glazeColor}" stop-opacity="0.9" />
        </radialGradient>
        <filter id="shadow" x="-10%" y="-10%" width="120%" height="120%">
            <feDropShadow dx="0" dy="12" stdDeviation="10" flood-color="#2A170F" flood-opacity="0.18" />
        </filter>
    </defs>
    <!-- Base Shadow -->
    <ellipse cx="140" cy="155" rx="100" ry="92" fill="#000000" opacity="0.12" filter="blur(10px)" />
    <!-- Dough Body -->
    <circle cx="140" cy="140" r="105" fill="url(#doughGrad)" stroke="{$shadowColor}" stroke-width="3" filter="url(#shadow)" />
    <!-- Center Hole Dough -->
    <circle cx="140" cy="140" r="42" fill="#FAF6EB" stroke="{$shadowColor}" stroke-width="2" />
    <!-- Glaze -->
    <path d="M 140 40
             C 175 38, 215 65, 230 100
             C 245 135, 240 180, 218 212
             C 196 244, 150 248, 115 242
             C 80 236, 45 208, 40 170
             C 35 132, 50 85, 85 55
             C 105 38, 122 41, 140 40 Z"
          fill="{$glazeColor}" opacity="0.95" />
    <path d="M 140 46
             C 170 44, 205 68, 222 98
             C 238 128, 232 170, 212 200
             C 192 230, 150 235, 118 230
             C 86 225, 54 200, 48 168
             C 42 134, 56 92, 88 62
             C 106 45, 124 47, 140 46 Z"
          fill="url(#glazeGrad)" />
    <!-- Glaze Hole Cutout -->
    <path d="M 140 92
             C 162 92, 182 110, 182 138
             C 182 165, 160 185, 138 185
             C 112 185, 95 162, 95 138
             C 95 112, 115 92, 140 92 Z"
          fill="#FAF6EB" />
    <!-- Glaze Specular Highlight -->
    <path d="M 90 68 C 115 52, 155 52, 180 62 C 185 64, 182 72, 176 70 C 153 62, 118 62, 96 76 C 90 80, 84 72, 90 68 Z" fill="#FFFFFF" opacity="0.65" />
    {$sprinklesSvg}
    {$crumbsSvg}
</svg>
SVG;
    }

    protected function svgFilledDonut($glazeTop, $glazeDeep, $glazeHighlight, $powder = false): string
    {
        $powderSvg = $powder ? '<circle cx="140" cy="140" r="85" fill="#FFFFFF" opacity="0.25" filter="blur(8px)" />' : '';

        return <<<SVG
<svg viewBox="0 0 280 280" fill="none" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <radialGradient id="filledDough" cx="40%" cy="35%" r="65%">
            <stop offset="0%" stop-color="#EDB072" />
            <stop offset="100%" stop-color="#C77833" />
        </radialGradient>
        <radialGradient id="ganacheGrad" cx="35%" cy="30%" r="70%">
            <stop offset="0%" stop-color="{$glazeHighlight}" />
            <stop offset="45%" stop-color="{$glazeTop}" />
            <stop offset="100%" stop-color="{$glazeDeep}" />
        </radialGradient>
    </defs>
    <!-- Base Shadow -->
    <ellipse cx="140" cy="158" rx="104" ry="92" fill="#000000" opacity="0.14" filter="blur(10px)" />
    <!-- Plump Filled Doughnut Body -->
    <circle cx="140" cy="140" r="105" fill="url(#filledDough)" stroke="#B36522" stroke-width="3" />
    <!-- Cream Filling Side Peek -->
    <ellipse cx="232" cy="145" rx="14" ry="10" fill="#FFF8E7" stroke="#E6BE8A" stroke-width="2" />
    <!-- Deep Ganache Crown -->
    <circle cx="140" cy="136" r="92" fill="url(#ganacheGrad)" />
    <!-- Glossy Specular Light -->
    <ellipse cx="115" cy="95" rx="35" ry="18" fill="#FFFFFF" opacity="0.35" transform="rotate(-25 115 95)" />
    <ellipse cx="165" cy="85" rx="16" ry="8" fill="#FFFFFF" opacity="0.25" transform="rotate(15 165 85)" />
    {$powderSvg}
</svg>
SVG;
    }

    protected function svgFritter(): string
    {
        return <<<SVG
<svg viewBox="0 0 280 280" fill="none" xmlns="http://www.w3.org/2000/svg">
    <!-- Craggy Fritter Shape -->
    <ellipse cx="140" cy="155" rx="102" ry="88" fill="#000000" opacity="0.14" filter="blur(10px)" />
    <path d="M 60 130 C 50 90, 90 55, 130 50 C 170 45, 215 70, 225 110 C 235 150, 220 200, 180 220 C 140 240, 85 225, 65 190 C 45 155, 70 140, 60 130 Z"
          fill="#944B18" stroke="#5E2C09" stroke-width="3" />
    <!-- Glaze veins -->
    <path d="M 85 105 C 120 90, 165 100, 195 130 C 205 140, 195 170, 160 185 C 125 200, 95 170, 85 140 Z"
          fill="#FAF0DD" opacity="0.65" filter="blur(2px)" />
</svg>
SVG;
    }

    protected function svgDrink($cupColor, $accentColor): string
    {
        return <<<SVG
<svg viewBox="0 0 280 280" fill="none" xmlns="http://www.w3.org/2000/svg">
    <!-- Cup Shadow -->
    <ellipse cx="140" cy="245" rx="60" ry="14" fill="#000000" opacity="0.12" filter="blur(8px)" />
    <!-- Cup Body -->
    <path d="M 85 85 L 100 235 C 101 242, 108 248, 116 248 L 164 248 C 172 248, 179 242, 180 235 L 195 85 Z"
          fill="#FAF6EB" stroke="#2A170F" stroke-width="3" />
    <!-- Liquid / Flavor Fill -->
    <path d="M 90 120 L 102 232 C 103 236, 107 240, 112 240 L 168 240 C 173 240, 177 236, 178 232 L 190 120 Z"
          fill="{$cupColor}" opacity="0.85" />
    <!-- Ice cubes / Froth -->
    <rect x="110" y="130" width="22" height="22" rx="4" fill="#FFFFFF" opacity="0.35" transform="rotate(15 110 130)" />
    <rect x="145" y="145" width="24" height="24" rx="4" fill="#FFFFFF" opacity="0.35" transform="rotate(-20 145 145)" />
    <!-- Cup Lid -->
    <path d="M 80 85 C 80 78, 86 72, 94 72 L 186 72 C 194 72, 200 78, 200 85 L 80 85 Z"
          fill="{$accentColor}" stroke="#2A170F" stroke-width="3" />
    <rect x="75" y="85" width="130" height="8" rx="3" fill="{$accentColor}" stroke="#2A170F" stroke-width="2" />
    <!-- Straw -->
    <path d="M 155 72 L 175 25" stroke="#F4B831" stroke-width="8" stroke-linecap="round" />
    <!-- Zeus Emblem Badge on Cup -->
    <circle cx="140" cy="175" r="24" fill="#C0395D" stroke="#FAF6EB" stroke-width="2" />
    <text x="140" y="180" font-family="Fredoka, sans-serif" font-size="10" font-weight="bold" fill="#FFFDF5" text-anchor="middle">ZEUS</text>
</svg>
SVG;
    }

    protected function svgCookie(string $doughColor, string $chipColor): string
    {
        $chips = '';
        foreach ([
            [88, 92, 9], [142, 70, 8], [187, 98, 10], [66, 137, 8],
            [113, 127, 10], [164, 133, 8], [213, 147, 7], [91, 184, 9],
            [146, 190, 10], [188, 184, 8], [123, 227, 7], [171, 90, 5],
        ] as [$x, $y, $radius]) {
            $chips .= "<circle cx='{$x}' cy='{$y}' r='{$radius}' fill='{$chipColor}' />";
        }

        return <<<SVG
<svg viewBox="0 0 280 280" fill="none" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <radialGradient id="cookieDough" cx="38%" cy="32%" r="70%">
            <stop offset="0%" stop-color="{$doughColor}" />
            <stop offset="100%" stop-color="#80502F" />
        </radialGradient>
    </defs>
    <ellipse cx="140" cy="238" rx="92" ry="15" fill="#000000" opacity="0.12" />
    <circle cx="140" cy="135" r="101" fill="url(#cookieDough)" stroke="#784728" stroke-width="5" />
    <path d="M75 82C99 54 136 43 171 55" stroke="#FFF0D0" stroke-width="10" stroke-linecap="round" opacity="0.35" />
    {$chips}
</svg>
SVG;
    }

    protected function svgBox(int $count, $boxColor, $ribbonColor): string
    {
        return <<<SVG
<svg viewBox="0 0 280 280" fill="none" xmlns="http://www.w3.org/2000/svg">
    <!-- Box Shadow -->
    <ellipse cx="140" cy="225" rx="105" ry="32" fill="#000000" opacity="0.14" filter="blur(10px)" />
    <!-- Box Base -->
    <path d="M 45 130 L 140 180 L 235 130 L 235 190 L 140 240 L 45 190 Z"
          fill="{$boxColor}" stroke="#2A170F" stroke-width="3" />
    <!-- Box Lid -->
    <path d="M 45 130 L 140 80 L 235 130 L 140 180 Z"
          fill="#FFFDF5" stroke="#2A170F" stroke-width="3" />
    <!-- Flaps 3D depth -->
    <path d="M 45 130 L 140 180 L 140 240 L 45 190 Z" fill="#E8DDB8" opacity="0.45" />
    <!-- Brand Ribbon / Band -->
    <path d="M 125 87 L 155 103 L 155 172 L 125 156 Z" fill="{$ribbonColor}" opacity="0.9" />
    <!-- Zeus Emblem on Box -->
    <circle cx="140" cy="130" r="28" fill="{$ribbonColor}" stroke="#FAF6EB" stroke-width="3" />
    <circle cx="140" cy="130" r="16" fill="#F4B831" />
    <text x="140" y="135" font-family="Fredoka, sans-serif" font-size="12" font-weight="bold" fill="#2A170F" text-anchor="middle">{$count}</text>
    <text x="140" y="146" font-family="Fredoka, sans-serif" font-size="8" font-weight="bold" fill="#FFFDF5" text-anchor="middle">PACK</text>
</svg>
SVG;
    }
}
