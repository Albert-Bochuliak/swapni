<?php

declare(strict_types=1);

$count = isset($argv[1]) ? max(1, (int) $argv[1]) : 1000;
$output = $argv[2] ?? __DIR__ . '/../storage/mock/marketplace_orders.json';

$firstNames = ['Jan', 'Piotr', 'Anna', 'Maria', 'Katarzyna', 'Pawel', 'Tomasz', 'Alicja', 'Marek', 'Natalia'];
$lastNames = ['Kowalski', 'Nowak', 'Wisniewski', 'Wojcik', 'Kowalczyk', 'Kaminska', 'Lewandowski', 'Zielinski'];
$cities = ['Warsaw', 'Krakow', 'Wroclaw', 'Poznan', 'Gdansk', 'Lodz', 'Szczecin', 'Lublin'];
$streets = ['Testowa', 'Kwiatowa', 'Polna', 'Dluga', 'Lipowa', 'Ogrodowa', 'Szkolna', 'Szeroka'];
$marketplaces = ['allegro', 'amazon', 'ebay', 'shopify'];

$orders = [];

for ($i = 1; $i <= $count; $i++) {
    $first = $firstNames[array_rand($firstNames)];
    $last = $lastNames[array_rand($lastNames)];
    $city = $cities[array_rand($cities)];
    $street = $streets[array_rand($streets)] . ' ' . random_int(1, 120);

    $postalCode = sprintf('%02d-%03d', random_int(10, 99), random_int(100, 999));
    $marketplace = $marketplaces[array_rand($marketplaces)];

    $itemCount = random_int(1, 3);
    $items = [];

    for ($j = 0; $j < $itemCount; $j++) {
        $items[] = [
            'ean' => (string) random_int(5900000000000, 5909999999999),
            'quantity' => random_int(1, 5),
            'price' => random_int(1999, 24999) / 100,
        ];
    }

    $orders[] = [
        'order_id' => 'A-' . str_pad((string) (10000 + $i), 5, '0', STR_PAD_LEFT),
        'marketplace' => $marketplace,
        'customer' => [
            'name' => $first . ' ' . $last,
            'email' => strtolower($first . '.' . $last . $i . '@example.com'),
            'street' => $street,
            'city' => $city,
            'postal_code' => $postalCode,
        ],
        'items' => $items,
    ];
}

$dir = dirname($output);
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

file_put_contents($output, json_encode($orders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo 'Generated orders: ' . count($orders) . PHP_EOL;
echo 'Output file: ' . realpath($output) . PHP_EOL;
