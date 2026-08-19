<?php

declare(strict_types=1);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$mockFile = getenv('MARKETPLACE_MOCK_FILE') ?: __DIR__ . '/../storage/mock/marketplace_orders.json';
$idempotencyFile = __DIR__ . '/../storage/mock/courier_idempotency.json';

if ($method === 'GET' && ($uri === '/' || $uri === '/orders')) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Marketplace Orders</title><style>body{font-family:Segoe UI,Arial,sans-serif;padding:24px;background:#f5f7fb;color:#111}h1{margin:0 0 8px}small{color:#555}.card{background:#fff;border:1px solid #dce3ef;border-radius:10px;padding:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{padding:8px 10px;border-bottom:1px solid #e9eef7;text-align:left;font-size:14px}th{background:#f0f4fb}code{background:#eef3ff;padding:2px 6px;border-radius:6px}</style></head><body>';
    echo '<h1>Marketplace Orders</h1><small>Simple optional page per task requirement.</small>';
    echo '<div class="card"><p>API endpoint: <code>/api/orders</code></p><table><thead><tr><th>Local ID</th><th>External Order ID</th><th>Marketplace</th><th>Customer Name</th><th>Customer Email</th><th>Customer Street</th><th>Customer City</th><th>Customer Postal</th><th>Status</th><th>Shipment ID</th><th>Tracking Number</th><th>Created At</th><th>Updated At</th></tr></thead><tbody>';

    if (is_file($mockFile)) {
        $json = file_get_contents($mockFile);
        $orders = json_decode($json ?: '[]', true);
        if (is_array($orders)) {
            $limit = min(1000, count($orders));
            for ($i = 0; $i < $limit; $i++) {
                $o = $orders[$i];
                $c = $o['customer'] ?? [];

                $localId = (string) ($o['id'] ?? '-');
                $externalOrderId = (string) ($o['external_order_id'] ?? ($o['order_id'] ?? '-'));
                $marketplace = (string) ($o['marketplace'] ?? '-');
                $customerName = (string) ($c['name'] ?? '-');
                $customerEmail = (string) ($c['email'] ?? '-');
                $customerStreet = (string) ($c['street'] ?? '-');
                $customerCity = (string) ($c['city'] ?? '-');
                $customerPostal = (string) ($c['postal_code'] ?? '-');
                $status = (string) ($o['status'] ?? '-');
                $shipmentId = (string) ($o['shipment_id'] ?? '-');
                $trackingNumber = (string) ($o['tracking_number'] ?? '-');
                $createdAt = (string) ($o['created_at'] ?? '-');
                $updatedAt = (string) ($o['updated_at'] ?? '-');

                echo '<tr>';
                echo '<td>' . htmlspecialchars($localId) . '</td>';
                echo '<td>' . htmlspecialchars($externalOrderId) . '</td>';
                echo '<td>' . htmlspecialchars($marketplace) . '</td>';
                echo '<td>' . htmlspecialchars($customerName) . '</td>';
                echo '<td>' . htmlspecialchars($customerEmail) . '</td>';
                echo '<td>' . htmlspecialchars($customerStreet) . '</td>';
                echo '<td>' . htmlspecialchars($customerCity) . '</td>';
                echo '<td>' . htmlspecialchars($customerPostal) . '</td>';
                echo '<td>' . htmlspecialchars($status) . '</td>';
                echo '<td>' . htmlspecialchars($shipmentId) . '</td>';
                echo '<td>' . htmlspecialchars($trackingNumber) . '</td>';
                echo '<td>' . htmlspecialchars($createdAt) . '</td>';
                echo '<td>' . htmlspecialchars($updatedAt) . '</td>';
                echo '</tr>';
            }
        }
    }

    echo '</tbody></table></div></body></html>';
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($method === 'GET' && $uri === '/api/orders') {
    if (!is_file($mockFile)) {
        http_response_code(404);
        echo json_encode([
            'error' => 'Marketplace mock file not found',
            'path' => $mockFile,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $json = file_get_contents($mockFile);
    if ($json === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to read marketplace mock file'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Invalid JSON in marketplace mock file',
            'details' => json_last_error_msg(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo $json;
    exit;
}

if ($method === 'POST' && $uri === '/api/shipments') {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '', true);

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON payload'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $required = [
        'external_order_id',
        'recipient_name',
        'recipient_street',
        'recipient_city',
        'recipient_postal_code',
    ];

    foreach ($required as $field) {
        if (!isset($payload[$field]) || $payload[$field] === '') {
            http_response_code(422);
            echo json_encode(['error' => 'Missing required field', 'field' => $field], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $idempotencyKey = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
    $map = [];

    if (is_file($idempotencyFile)) {
        $existing = file_get_contents($idempotencyFile);
        $decoded = json_decode($existing ?: '', true);
        if (is_array($decoded)) {
            $map = $decoded;
        }
    }

    if ($idempotencyKey !== '' && isset($map[$idempotencyKey])) {
        echo json_encode($map[$idempotencyKey], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $externalId = (string) $payload['external_order_id'];
    $shipmentId = 'SHP-' . strtoupper(substr(hash('sha256', 'shipment:' . $externalId), 0, 8));
    $tracking = 'PL' . str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT);

    $response = [
        'shipment_id' => $shipmentId,
        'tracking_number' => $tracking,
    ];

    if ($idempotencyKey !== '') {
        $map[$idempotencyKey] = $response;
        file_put_contents(
            $idempotencyFile,
            json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(404);
echo json_encode([
    'error' => 'Not Found',
    'method' => $method,
    'uri' => $uri,
], JSON_UNESCAPED_UNICODE);