<?php

require_once __DIR__ . '/../config/config.php';

// Raised when the kitchen is full: a business outcome the caller reports to a
// human. Bad arguments throw InvalidArgumentException instead, because those are
// programming errors and no message to the admin would help.
class CapacityException extends RuntimeException
{
}

function capacity_remaining(PDO $db, string $date): int
{
    $stmt = $db->prepare(
        'SELECT max_pcs, booked_pcs
         FROM production_capacities
         WHERE capacity_date = ?
         LIMIT 1'
    );
    $stmt->execute([$date]);
    $row = $stmt->fetch();

    // No row means nothing has been booked or overridden for this date, so the
    // whole default ceiling is open (PRD §4).
    if ($row === false) {
        return DEFAULT_CAPACITY;
    }

    // PRD §4 defines remaining as the plain difference, and it is left plain: an
    // override that drops max_pcs below what is already booked produces a
    // negative number, and an admin who has over-committed a date needs to see
    // that rather than a reassuring zero.
    return (int) $row['max_pcs'] - (int) $row['booked_pcs'];
}

function capacity_commit(PDO $db, string $date, int $pcs): void
{
    if ($pcs < 1) {
        throw new InvalidArgumentException('capacity_commit expects a positive pcs count, got ' . $pcs . '.');
    }

    // The caller may already own a transaction. S12 verifies an order and commits
    // its capacity in one unit of work so that a CapacityException rolls the
    // status change back with it, and beginning a second transaction here would
    // throw. When nobody else owns one, this function opens and closes its own.
    $ownsTransaction = !$db->inTransaction();

    if ($ownsTransaction) {
        $db->beginTransaction();
    }

    try {
        capacity_ensure_row($db, $date);

        // FOR UPDATE holds this row for the rest of the transaction. Without it,
        // two verifications for the same date could both read the same
        // booked_pcs, both find room, and both write — overselling the kitchen.
        $stmt = $db->prepare(
            'SELECT max_pcs, booked_pcs
             FROM production_capacities
             WHERE capacity_date = ?
             FOR UPDATE'
        );
        $stmt->execute([$date]);
        $row = $stmt->fetch();

        $maxPcs    = (int) $row['max_pcs'];
        $bookedPcs = (int) $row['booked_pcs'];

        if ($bookedPcs + $pcs > $maxPcs) {
            throw new CapacityException(
                'Kapasitas ' . $date . ' tidak cukup: tersisa ' . ($maxPcs - $bookedPcs)
                . ' pcs, dibutuhkan ' . $pcs . ' pcs.'
            );
        }

        $update = $db->prepare(
            'UPDATE production_capacities
             SET booked_pcs = booked_pcs + :pcs
             WHERE capacity_date = :date'
        );
        $update->execute(['pcs' => $pcs, 'date' => $date]);

        if ($ownsTransaction) {
            $db->commit();
        }
    } catch (Throwable $ex) {
        // Only unwind what belongs to this call. If the caller owns the
        // transaction it is theirs to roll back, and doing it here would discard
        // work they have not finished with.
        if ($ownsTransaction) {
            $db->rollBack();
        }

        throw $ex;
    }
}

function capacity_release(PDO $db, string $date, int $pcs): void
{
    if ($pcs < 1) {
        throw new InvalidArgumentException('capacity_release expects a positive pcs count, got ' . $pcs . '.');
    }

    // One statement, so no lock and no explicit transaction: the arithmetic runs
    // inside the database and joins the caller's transaction if there is one.
    // GREATEST floors the result at zero — a negative booked_pcs would corrupt
    // every later remaining calculation for that date.
    $stmt = $db->prepare(
        'UPDATE production_capacities
         SET booked_pcs = GREATEST(0, booked_pcs - :pcs)
         WHERE capacity_date = :date'
    );
    $stmt->execute(['pcs' => $pcs, 'date' => $date]);
}

function capacity_override(PDO $db, string $date, int $maxPcs, string $reason): void
{
    $reason = trim($reason);

    // PRD §4: the justification is mandatory, so that a raised ceiling can be
    // reviewed later.
    if ($reason === '') {
        throw new InvalidArgumentException('capacity_override requires a non-empty reason (PRD §4).');
    }

    if ($maxPcs < 0) {
        throw new InvalidArgumentException('capacity_override expects a non-negative ceiling, got ' . $maxPcs . '.');
    }

    capacity_ensure_row($db, $date);

    $stmt = $db->prepare(
        'UPDATE production_capacities
         SET max_pcs = :max_pcs, override_reason = :reason
         WHERE capacity_date = :date'
    );
    $stmt->execute(['max_pcs' => $maxPcs, 'reason' => $reason, 'date' => $date]);
}

// db/seed.sql opens 60 days; a delivery date past that window has no row yet.
// PRD §4 puts the default ceiling on every date, so the row is created on first
// use rather than the order being refused for a date nobody has opened.
//
// ON DUPLICATE KEY UPDATE assigns the column to itself: a deliberate no-op that
// leaves max_pcs and updated_at alone while still taking the row lock, which
// closes the window where two transactions both find the row missing and both
// try to insert it.
function capacity_ensure_row(PDO $db, string $date): void
{
    $stmt = $db->prepare(
        'INSERT INTO production_capacities (capacity_date, max_pcs, booked_pcs)
         VALUES (:date, :max_pcs, 0)
         ON DUPLICATE KEY UPDATE capacity_date = capacity_date'
    );
    $stmt->execute(['date' => $date, 'max_pcs' => DEFAULT_CAPACITY]);
}
