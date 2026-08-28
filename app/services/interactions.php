<?php

require_once __DIR__ . '/../lib/db.php';

const INTERACTION_TYPES = ['follow_up', 'komplain', 'penawaran', 'lainnya'];

function interaction_create(PDO $db, int $userId, int $adminId, string $type, string $notes): int
{
    $notes = trim($notes);
    if (!in_array($type, INTERACTION_TYPES, true)) {
        throw new InvalidArgumentException('Jenis interaksi tidak valid.');
    }
    if ($notes === '') {
        throw new InvalidArgumentException('Catatan interaksi wajib diisi.');
    }

    $roleStmt = $db->prepare('SELECT id, role FROM users WHERE id IN (:user_id, :admin_id)');
    $roleStmt->execute(['user_id' => $userId, 'admin_id' => $adminId]);
    $roles = [];
    foreach ($roleStmt->fetchAll() as $row) {
        $roles[(int) $row['id']] = $row['role'];
    }
    if (($roles[$userId] ?? null) !== 'client') {
        throw new InvalidArgumentException('Klien tidak ditemukan.');
    }
    if (($roles[$adminId] ?? null) !== 'admin') {
        throw new InvalidArgumentException('Admin tidak valid.');
    }

    $stmt = $db->prepare(
        'INSERT INTO client_interactions (user_id, admin_id, interaction_type, notes, interaction_date)
         VALUES (:user_id, :admin_id, :interaction_type, :notes, NOW())'
    );
    $stmt->execute([
        'user_id' => $userId,
        'admin_id' => $adminId,
        'interaction_type' => $type,
        'notes' => $notes,
    ]);

    return (int) $db->lastInsertId();
}

function interactions_count(PDO $db, array $filters = []): int
{
    [$where, $params] = interaction_filters($filters);
    $sql = 'SELECT COUNT(*) FROM client_interactions ci' . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function interactions_page(PDO $db, array $filters, int $limit, int $offset): array
{
    [$where, $params] = interaction_filters($filters);
    $whereClause = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    $stmt = $db->prepare(
        "SELECT ci.id, ci.user_id, ci.admin_id, ci.interaction_type, ci.notes,
                ci.interaction_date, u.name AS client_name, u.business_name,
                a.name AS admin_name
         FROM client_interactions ci
         JOIN users u ON u.id = ci.user_id
         JOIN users a ON a.id = ci.admin_id
         {$whereClause}
         ORDER BY ci.interaction_date DESC, ci.id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function interaction_clients(PDO $db): array
{
    $stmt = $db->prepare("SELECT id, name, business_name, phone FROM users WHERE role = 'client' ORDER BY business_name, name");
    $stmt->execute();
    return $stmt->fetchAll();
}

function interaction_filters(array $filters): array
{
    $where = [];
    $params = [];
    if (!empty($filters['user_id'])) {
        $where[] = 'ci.user_id = :user_id';
        $params['user_id'] = (int) $filters['user_id'];
    }
    if (!empty($filters['interaction_type'])) {
        if (!in_array($filters['interaction_type'], INTERACTION_TYPES, true)) {
            throw new InvalidArgumentException('Jenis interaksi tidak valid.');
        }
        $where[] = 'ci.interaction_type = :interaction_type';
        $params['interaction_type'] = $filters['interaction_type'];
    }
    return [$where, $params];
}
