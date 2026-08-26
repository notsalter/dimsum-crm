<?php

// Clamps a requested page against the real number of pages and returns the
// LIMIT/OFFSET pair for it. The page number arrives from the query string, so
// ?page=abc, ?page=-3 and ?page=9999 all have to land somewhere real rather than
// producing a negative OFFSET or an empty table.
function paginate(int $total, int $perPage, int $requestedPage): array
{
    $perPage = max(1, $perPage);
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = max(1, min($requestedPage, $pages));

    return [
        'page'     => $page,
        'per_page' => $perPage,
        'offset'   => ($page - 1) * $perPage,
        'total'    => $total,
        'pages'    => $pages,
    ];
}
