<?php

require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/order_queries.php';

const INVOICE_SELLER = [
    'name'         => 'Dimsum Jakarta',
    'tagline'      => 'Katering & Spesialis Dimsum Premium',
    'address'      => 'Jl. Raya Jakarta No. 123, Jakarta Selatan',
    'phone'        => '0812-3456-7890',
    'email'        => 'sales@dimsumjakarta.test',
    'bank_name'    => 'Bank BCA',
    'bank_account' => '1234567890',
    'bank_holder'  => 'Dimsum Jakarta',
];

function invoice_assemble(PDO $db, int $orderId, ?int $userId = null, bool $isAdmin = false): ?array
{
    // Access control: admins see any invoice; clients see only their own.
    $scopedUserId = $isAdmin ? null : $userId;
    $order = order_find_with_details($db, $orderId, $scopedUserId);

    if ($order === null) {
        return null;
    }

    $daysIndo   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $monthsIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $timeOrder  = strtotime($order['order_date']);
    $orderFormatted = date('j', $timeOrder) . ' ' . $monthsIndo[(int) date('n', $timeOrder)] . ' ' . date('Y, H:i', $timeOrder) . ' WIB';

    $timeDeliv  = strtotime($order['delivery_date']);
    $delivFormatted = $daysIndo[(int) date('w', $timeDeliv)] . ', ' . date('j', $timeDeliv) . ' ' . $monthsIndo[(int) date('n', $timeDeliv)] . ' ' . date('Y', $timeDeliv);

    $itemsSum = 0.0;
    $items = [];

    foreach ($order['items'] as $index => $item) {
        $subtotal = (float) $item['subtotal'];
        $itemsSum += $subtotal;
        $isPromoBox = ($subtotal === 0.0 && (int) $item['pcs_per_unit'] === 0);

        $items[] = [
            'number'              => $index + 1,
            'product_id'          => (int) $item['product_id'],
            'product_name'        => $item['product_name'],
            'product_description' => $item['product_description'] ?? '',
            'unit_price'          => (float) $item['unit_price'],
            'quantity'            => (int) $item['quantity'],
            'pcs_per_unit'        => (int) $item['pcs_per_unit'],
            'total_pcs'           => (int) $item['quantity'] * (int) $item['pcs_per_unit'],
            'subtotal'            => $subtotal,
            'is_promo_box'        => $isPromoBox,
        ];
    }

    // PRD §7.3 & S9 handoff: orders table has no box_fee column. Box fee is derived
    // as total_amount minus the sum of order_items subtotals.
    $derivedBoxFee = max(0.0, (float) $order['total_amount'] - $itemsSum);

    return [
        'seller' => INVOICE_SELLER,
        'client' => [
            'client_name'      => $order['client_name'],
            'business_name'    => $order['business_name'],
            'client_email'     => $order['client_email'],
            'client_phone'     => $order['client_phone'] ?? '-',
            'company_address'  => $order['company_address'] ?? '-',
        ],
        'order' => [
            'id'                      => (int) $order['id'],
            'invoice_number'          => $order['invoice_number'],
            'order_date'              => $order['order_date'],
            'order_date_formatted'    => $orderFormatted,
            'delivery_date'           => $order['delivery_date'],
            'delivery_date_formatted' => $delivFormatted,
            'delivery_method'         => $order['delivery_method'],
            'total_pcs'               => (int) $order['total_pcs'],
            'total_amount'            => (float) $order['total_amount'],
            'promo_applied'           => (bool) $order['promo_applied'],
            'status'                  => $order['status'],
            'notes'                   => $order['notes'] ?? null,
            'payment_proof'           => $order['payment_proof'] ?? null,
            'verified_at'             => $order['verified_at'] ?? null,
        ],
        'items' => $items,
        'financials' => [
            'items_subtotal' => $itemsSum,
            'box_fee'        => $derivedBoxFee,
            'promo_applied'  => (bool) $order['promo_applied'],
            'total_amount'   => (float) $order['total_amount'],
            'total_pcs'      => (int) $order['total_pcs'],
        ],
    ];
}

