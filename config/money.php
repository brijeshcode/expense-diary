<?php

$groups = [
    'Food' => 'utensils coffee pizza wine ice-cream-cone egg-fried utensils-crossed cookie cup-soda apple salad cake-slice beer soup sandwich croissant drumstick fish cherry carrot candy cup-soda milk wheat beef hamburger popcorn martini',
    'Shopping' => 'shopping-cart shopping-bag store shirt gem tag package gift barcode ticket-percent glasses watch backpack',
    'Transport' => 'fuel car bus train bike plane truck car-taxi-front bus-front ship sailboat motorbike parking-meter tram-front rocket',
    'Home & Bills' => 'receipt zap droplet flame wifi smartphone tv house bed sofa receipt-text bath lamp refrigerator washing-machine key plug lightbulb hammer paintbrush phone',
    'Health & Fitness' => 'heart-pulse stethoscope pill hospital dumbbell syringe activity bandage thermometer brain eye',
    'Money & Finance' => 'landmark banknote coins wallet credit-card piggy-bank briefcase percent trending-up rotate-ccw hand-coins chart-pie chart-column arrow-left-right send shield-check circle-dollar-sign badge-indian-rupee calculator scale vault',
    'Family & Kids' => 'users baby puzzle heart-handshake heart blocks school bike toy-brick smile-plus cake',
    'Entertainment' => 'music clapperboard popcorn gamepad-2 ticket sparkles camera headphones guitar party-popper film book dices palette mic drama',
    'Travel' => 'plane luggage tent mountain umbrella tree-palm map compass globe hotel sun waves ship-wheel map-pin',
    'Work & Education' => 'graduation-cap book-open laptop briefcase-business pencil building-2 mail printer library notebook-pen clipboard-list presentation monitor',
    'Personal care' => 'scissors flower flower-2 sparkle shower-head spray-can bath smile',
    'Pets & Nature' => 'paw-print bird cat dog fish leaf trees sprout bug rabbit turtle squirrel cloud-rain snowflake',
    'Misc' => 'star ellipsis wrench footprints cigarette qr-code circle shapes bell flag bookmark lock hand-heart recycle trash-2 settings infinity',
];

$groups = array_map(fn ($s) => array_values(array_unique(explode(' ', $s))), $groups);

return [
    // Fixed palette for category/account badges. Append only: stored hexes and index lookups must keep working.
    'colors' => [
        '#ef4444', '#3b82f6', '#22c55e', '#f59e0b', '#8b5cf6', '#14b8a6', '#ec4899', '#f97316', '#6366f1', '#84cc16',
        '#06b6d4', '#d946ef', '#f43f5e', '#0ea5e9', '#10b981', '#eab308', '#a855f7', '#fb7185', '#64748b', '#78716c',
        '#e57373', '#ffb74d', '#fff176', '#aed581', '#4db6ac', '#4dd0e1', '#64b5f6', '#9575cd', '#f06292', '#ba68c8',
        '#a1887f', '#8d6e63', '#90a4ae', '#607d8b', '#9e9e9e', '#455a64',
    ],

    // Curated Lucide icons by group (blade-lucide-icons: lucide-<name>).
    'icon_groups' => $groups,

    // Flat list used for validation.
    'icons' => array_values(array_unique(array_merge(array_merge(...array_values($groups)), [
        'utensils', 'coffee', 'pizza', 'wine', 'ice-cream-cone', 'shopping-cart', 'shopping-bag', 'store', 'shirt', 'gem',
        'receipt', 'zap', 'droplet', 'flame', 'wifi', 'smartphone', 'tv', 'house', 'bed', 'sofa',
        'landmark', 'banknote', 'coins', 'wallet', 'credit-card', 'piggy-bank', 'briefcase', 'percent', 'trending-up', 'rotate-ccw',
        'fuel', 'car', 'bus', 'train', 'bike', 'plane', 'truck', 'tent', 'mountain', 'umbrella',
        'heart-pulse', 'stethoscope', 'pill', 'hospital', 'dumbbell', 'graduation-cap', 'book-open', 'laptop', 'camera', 'music',
        'clapperboard', 'popcorn', 'gamepad-2', 'ticket', 'gift', 'sparkles', 'scissors', 'baby', 'paw-print', 'wrench',
        'users', 'star', 'tag', 'ellipsis', 'arrow-left-right', 'egg-fried', 'cigarette', 'cookie', 'package', 'bath',
        'utensils-crossed', 'heart-handshake', 'cup-soda', 'flower', 'apple', 'send', 'shield-check', 'hand-coins', 'salad', 'shapes',
        'chart-pie', 'building-2', 'cake-slice', 'mail', 'printer', 'beer', 'footprints', 'flower-2', 'pencil', 'chart-column',
        'receipt-text', 'car-taxi-front', 'puzzle', 'luggage', 'qr-code', 'tree-palm', 'circle',
    ]))),
];
