<?php

$groups = [
    'Food' => 'utensils coffee pizza wine ice-cream-cone egg-fried utensils-crossed cookie cup-soda apple salad cake-slice beer soup sandwich croissant drumstick fish cherry carrot candy cup-soda milk wheat beef hamburger popcorn martini',
    'Shopping' => 'shopping-cart shopping-bag store shirt gem tag package gift barcode ticket-percent glasses watch backpack',
    'Transport' => 'fuel car bus train bike plane truck car-taxi-front bus-front ship sailboat motorbike parking-meter tram-front rocket',
    'Home & Bills' => 'lpg-cylinder receipt zap droplet flame wifi smartphone tv house bed sofa receipt-text bath lamp refrigerator washing-machine key plug lightbulb hammer paintbrush phone',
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
    // Picker swatches (8 x 5). Any #RRGGBB is valid; nothing depends on indexes (import hashes into this list).
    'colors' => [
        '#e57373', '#f26b5b', '#f07baf', '#f48a9b', '#e96a5a', '#f05a6e', '#c0604a', '#d483de',
        '#f0953a', '#ffb74d', '#f0a64b', '#ffc83d', '#fff176', '#e2e02a', '#d4c84a', '#cfc224',
        '#aed581', '#7cb342', '#6dd42a', '#4caf50', '#3ddc97', '#5ccb9f', '#2dcca7', '#4db6ac',
        '#14c6c6', '#4dd0e1', '#40b8f0', '#5db2e0', '#64b5f6', '#4a90e2', '#3c9ad8', '#6b72d8',
        '#a08ceb', '#9575cd', '#c69cf0', '#b388ff', '#a1887f', '#8d6e63', '#90a4ae', '#9e9e9e',
    ],

    // Curated Lucide icons by group (blade-lucide-icons: lucide-<name>).
    'icon_groups' => $groups,

    // Icons drawn in resources/svg/icons (everything else is Lucide).
    'custom_icons' => ['lpg-cylinder'],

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
        'lpg-cylinder', 'disc-3', 'concierge-bell', 'indian-rupee', 'cross', 'chart-no-axes-combined', 'user-round', 'building',
        'wallet-cards', 'pencil-ruler', 'chart-candlestick', 'file-text', 'library-big', 'smartphone-nfc', 'motorbike', 'bus-front', 'croissant', 'briefcase-business', 'hand-heart', 'plug', 'hotel',
    ]))),
];
