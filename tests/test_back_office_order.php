<?php

$failures = [];

function check_back_office(string $label, bool $passed): void
{
    global $failures;
    echo $passed ? 'PASS  ' : 'FAIL  ', $label, PHP_EOL;
    if (!$passed) {
        $failures[] = $label;
    }
}

$controllerPath = __DIR__ . '/../public/admin/orders/create.php';
$capacityPath = __DIR__ . '/../public/admin/orders/capacity.php';
$viewPath = __DIR__ . '/../app/views/klien/checkout.php';
$controller = file_get_contents($controllerPath);
$capacity = file_get_contents($capacityPath);
$view = file_get_contents($viewPath);

check_back_office('admin order entry controller exists', is_file($controllerPath));
check_back_office('admin capacity endpoint exists', is_file($capacityPath));
check_back_office('admin guard is first on order entry', str_contains(trim((string) fgets(fopen($controllerPath, 'r'))), 'guard_admin.php'));
check_back_office('admin guard is first on capacity endpoint', str_contains(trim((string) fgets(fopen($capacityPath, 'r'))), 'guard_admin.php'));
check_back_office('state-changing submission verifies CSRF', str_contains($controller, 'csrf_verify()'));
check_back_office('admin selects an existing client', str_contains($controller, "role = 'client'") && str_contains($view, 'name="client_id"'));
check_back_office('admin entry reuses the S8 checkout view', str_contains($controller, "app/views/klien/checkout.php"));
check_back_office('authoritative quote uses existing byob_quote()', str_contains($controller, 'byob_quote($lines, order_catalog($db))'));
check_back_office('order creation uses existing create_order()', str_contains($controller, 'create_order($db, $clientId'));
check_back_office('capacity override uses existing capacity_override()', str_contains($controller, 'capacity_override($db'));
check_back_office('no pricing constants are reimplemented in controller', !str_contains($controller, 'BOX_FEE') && !str_contains($controller, 'PROMO_THRESHOLD'));
check_back_office('admin mode permits selecting a full date for explicit override', str_contains($view, 'opt.disabled = !isAdminEntry'));

if ($failures !== []) {
    echo count($failures), ' FAILED', PHP_EOL;
    exit(1);
}

echo 'all back-office order entry checks passed', PHP_EOL;
