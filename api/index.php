<?php
// api/index.php — Main API router

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

// Parse the request
$request_uri = $_SERVER['REQUEST_URI'];
$base_path   = '/apartment-management/api';
$path        = parse_url($request_uri, PHP_URL_PATH);
$path        = str_replace($base_path, '', $path);
$path        = trim($path, '/');
$segments    = explode('/', $path);
$resource    = $segments[0] ?? '';
$id          = $segments[1] ?? null;
$method      = $_SERVER['REQUEST_METHOD'];

// Route to the correct handler
switch ($resource) {
    case 'apartments':
        require_once 'apartments.php';
        handleApartments($method, $id);
        break;
    case 'tenants':
        require_once 'tenants.php';
        handleTenants($method, $id);
        break;
    case 'leases':
        require_once 'leases.php';
        handleLeases($method, $id);
        break;
    case 'payments':
        require_once 'payments.php';
        handlePayments($method, $id);
        break;
    case 'dashboard':
        require_once 'dashboard.php';
        handleDashboard();
        break;
    default:
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
        break;
}
?>
