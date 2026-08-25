<?php

require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST
         . ';port=' . DB_PORT
         . ';dbname=' . DB_NAME
         . ';charset=' . DB_CHARSET;

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Real server-side prepares. Emulation would quote every bound value
            // as a string, which breaks LIMIT/OFFSET and turns DECIMAL
            // comparisons into string comparisons.
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Integer columns come back as int; DECIMAL still comes back as a
            // string, which is what the money handling in AGENTS.md wants.
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    } catch (PDOException $ex) {
        // Letting this propagate would print the constructor arguments —
        // including the password — in the stack trace.
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Database connection failed: ' . $ex->getMessage() . "\n");
    }

    return $pdo;
}
