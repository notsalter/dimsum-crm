<?php

require_once __DIR__ . '/../lib/db.php';

const PRODUCT_COLUMNS = 'id, name, description, price, pcs_per_unit, is_customizable, image';

function products_count(PDO $db): int
{
    return (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
}

function products_page(PDO $db, int $limit, int $offset): array
{
    // ORDER BY id, not name: paging is only coherent over a total order, and ids
    // are the one column here that cannot collide.
    $stmt = $db->prepare(
        'SELECT ' . PRODUCT_COLUMNS . '
         FROM products
         ORDER BY id
         LIMIT :limit OFFSET :offset'
    );

    // Bound as integers. With emulated prepares off the driver would send these
    // quoted, and MySQL rejects a quoted LIMIT.
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function products_all(PDO $db): array
{
    return $db->query('SELECT ' . PRODUCT_COLUMNS . ' FROM products ORDER BY id')->fetchAll();
}

function product_find(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT ' . PRODUCT_COLUMNS . ' FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    return $product === false ? null : $product;
}

function product_create(PDO $db, array $data): int
{
    $stmt = $db->prepare(
        'INSERT INTO products (name, description, price, pcs_per_unit, is_customizable, image)
         VALUES (:name, :description, :price, :pcs_per_unit, :is_customizable, :image)'
    );
    $stmt->execute(product_params($data));

    return (int) $db->lastInsertId();
}

function product_update(PDO $db, int $id, array $data): void
{
    $stmt = $db->prepare(
        'UPDATE products
         SET name = :name,
             description = :description,
             price = :price,
             pcs_per_unit = :pcs_per_unit,
             is_customizable = :is_customizable,
             image = :image
         WHERE id = :id'
    );
    $stmt->execute(product_params($data) + ['id' => $id]);
}

// Throws PDOException with SQLSTATE 23000 when the product appears on an order:
// order_items.product_id is RESTRICT (PRD §7.4), so the caller reports it rather
// than the row being removed and the order line orphaned.
function product_delete(PDO $db, int $id): void
{
    $product = product_find($db, $id);
    $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);

    if ($product !== null && !empty($product['image'])) {
        require_once __DIR__ . '/../lib/upload.php';
        delete_product_image($product['image']);
    }
}

function product_params(array $data): array
{
    return [
        'name' => $data['name'],
        // PRD §7.2 has description nullable, so a blank field is NULL rather
        // than an empty string.
        'description' => $data['description'] === '' ? null : $data['description'],
        // Left as the validated string: DECIMAL(10,2) round-trips it exactly,
        // and a float cast here would be the one place money loses precision.
        'price'           => $data['price'],
        'pcs_per_unit'    => (int) $data['pcs_per_unit'],
        'is_customizable' => (int) $data['is_customizable'],
        'image'           => !empty($data['image']) ? $data['image'] : null,
    ];
}

