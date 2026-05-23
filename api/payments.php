<?php
// api/payments.php — CRUD for payments

function handlePayments($method, $id) {
    $db   = new Database();
    $conn = $db->getConnection();

    switch ($method) {
        case 'GET':
            if ($id) {
                $stmt = $conn->prepare("
                    SELECT p.*,
                        l.monthly_rent,
                        a.unit_number,
                        CONCAT(t.first_name,' ',t.last_name) AS tenant_name
                    FROM payments p
                    JOIN leases     l ON p.lease_id    = l.id
                    JOIN apartments a ON l.apartment_id = a.id
                    JOIN tenants    t ON l.tenant_id    = t.id
                    WHERE p.id = ?
                ");
                $stmt->execute([$id]);
                $pay = $stmt->fetch();
                if ($pay) {
                    echo json_encode(['success' => true, 'data' => $pay]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Payment not found']);
                }
            } else {
                $lease_id = $_GET['lease_id'] ?? null;
                if ($lease_id) {
                    $stmt = $conn->prepare("
                        SELECT p.*,
                            CONCAT(t.first_name,' ',t.last_name) AS tenant_name,
                            a.unit_number
                        FROM payments p
                        JOIN leases     l ON p.lease_id    = l.id
                        JOIN apartments a ON l.apartment_id = a.id
                        JOIN tenants    t ON l.tenant_id    = t.id
                        WHERE p.lease_id = ?
                        ORDER BY p.payment_date DESC
                    ");
                    $stmt->execute([$lease_id]);
                } else {
                    $stmt = $conn->prepare("
                        SELECT p.*,
                            CONCAT(t.first_name,' ',t.last_name) AS tenant_name,
                            a.unit_number
                        FROM payments p
                        JOIN leases     l ON p.lease_id    = l.id
                        JOIN apartments a ON l.apartment_id = a.id
                        JOIN tenants    t ON l.tenant_id    = t.id
                        ORDER BY p.payment_date DESC
                    ");
                    $stmt->execute();
                }
                $payments = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $payments, 'count' => count($payments)]);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            $required = ['lease_id', 'amount', 'payment_date', 'period_month'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
                    return;
                }
            }
            $stmt = $conn->prepare("
                INSERT INTO payments (lease_id, amount, payment_date, method, period_month, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['lease_id'],
                $data['amount'],
                $data['payment_date'],
                $data['method']       ?? 'Cash',
                $data['period_month'],
                $data['status']       ?? 'Paid',
                $data['notes']        ?? null,
            ]);
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Payment recorded', 'id' => $conn->lastInsertId()]);
            break;

        case 'PUT':
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $conn->prepare("
                UPDATE payments
                SET lease_id=?, amount=?, payment_date=?, method=?, period_month=?, status=?, notes=?
                WHERE id=?
            ");
            $stmt->execute([
                $data['lease_id'],
                $data['amount'],
                $data['payment_date'],
                $data['method']       ?? 'Cash',
                $data['period_month'],
                $data['status']       ?? 'Paid',
                $data['notes']        ?? null,
                $id
            ]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Payment updated']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Payment not found or no changes']);
            }
            break;

        case 'DELETE':
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            $stmt = $conn->prepare("DELETE FROM payments WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Payment deleted']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
}
?>
