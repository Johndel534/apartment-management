<?php
// api/dashboard.php — Summary stats for the dashboard

function handleDashboard() {
    $db   = new Database();
    $conn = $db->getConnection();

    // Apartment counts by status
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_units,
            SUM(status = 'Available')           AS available,
            SUM(status = 'Occupied')            AS occupied,
            SUM(status = 'Under Maintenance')   AS maintenance
        FROM apartments
    ");
    $stmt->execute();
    $units = $stmt->fetch();

    // Total tenants
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM tenants");
    $stmt->execute();
    $tenants = $stmt->fetch();

    // Active leases
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM leases WHERE status = 'Active'");
    $stmt->execute();
    $leases = $stmt->fetch();

    // Revenue this month
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(amount), 0) AS monthly_revenue
        FROM payments
        WHERE period_month = DATE_FORMAT(CURDATE(), '%Y-%m')
          AND status = 'Paid'
    ");
    $stmt->execute();
    $revenue = $stmt->fetch();

    // Recent payments (last 5)
    $stmt = $conn->prepare("
        SELECT p.*, a.unit_number,
            CONCAT(t.first_name,' ',t.last_name) AS tenant_name
        FROM payments p
        JOIN leases l ON p.lease_id = l.id
        JOIN apartments a ON l.apartment_id = a.id
        JOIN tenants t ON l.tenant_id = t.id
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $recentPayments = $stmt->fetchAll();

    // Expiring leases in next 30 days
    $stmt = $conn->prepare("
        SELECT l.*, a.unit_number,
            CONCAT(t.first_name,' ',t.last_name) AS tenant_name,
            DATEDIFF(l.end_date, CURDATE()) AS days_until_expiry
        FROM leases l
        JOIN apartments a ON l.apartment_id = a.id
        JOIN tenants t ON l.tenant_id = t.id
        WHERE l.status = 'Active'
          AND l.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY l.end_date ASC
    ");
    $stmt->execute();
    $expiringLeases = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data'    => [
            'units'           => $units,
            'total_tenants'   => (int)$tenants['total'],
            'active_leases'   => (int)$leases['total'],
            'monthly_revenue' => (float)$revenue['monthly_revenue'],
            'recent_payments' => $recentPayments,
            'expiring_leases' => $expiringLeases,
        ]
    ]);
}
?>
