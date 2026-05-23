<?php
// api/leases.php — CRUD for leases

function handleLeases($method, $id) {
    $db   = new Database();
    $conn = $db->getConnection();

    switch ($method) {
        case 'GET':
            if ($id) {
                $stmt = $conn->prepare("
                    SELECT l.*,
                        a.unit_number, a.type AS apartment_type,
                        t.first_name, t.last_name, t.email, t.phone
                    FROM leases l
                    JOIN apartments a ON l.apartment_id = a.id
                    JOIN tenants    t ON l.tenant_id    = t.id
                    WHERE l.id = ?
                ");
                $stmt->execute([$id]);
                $lease = $stmt->fetch();
                if ($lease) {
                    echo json_encode(['success' => true, 'data' => $lease]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Lease not found']);
                }
            } else {
                $status = $_GET['status'] ?? null;
                if ($status) {
                    $stmt = $conn->prepare("
                        SELECT l.*,
                            a.unit_number, a.type AS apartment_type,
                            t.first_name, t.last_name
                        FROM leases l
                        JOIN apartments a ON l.apartment_id = a.id
                        JOIN tenants    t ON l.tenant_id    = t.id
                        WHERE l.status = ?
                        ORDER BY l.start_date DESC
                    ");
                    $stmt->execute([$status]);
                } else {
                    $stmt = $conn->prepare("
                        SELECT l.*,
                            a.unit_number, a.type AS apartment_type,
                            t.first_name, t.last_name
                        FROM leases l
                        JOIN apartments a ON l.apartment_id = a.id
                        JOIN tenants    t ON l.tenant_id    = t.id
                        ORDER BY l.start_date DESC
                    ");
                    $stmt->execute();
                }
                $leases = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $leases, 'count' => count($leases)]);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            $required = ['apartment_id', 'tenant_id', 'start_date', 'end_date', 'monthly_rent'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
                    return;
                }
            }
            // Begin transaction
            $conn->beginTransaction();
            try {
                $stmt = $conn->prepare("
                    INSERT INTO leases (apartment_id, tenant_id, start_date, end_date, monthly_rent, deposit, status, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $data['apartment_id'],
                    $data['tenant_id'],
                    $data['start_date'],
                    $data['end_date'],
                    $data['monthly_rent'],
                    $data['deposit'] ?? 0,
                    $data['status']  ?? 'Active',
                    $data['notes']   ?? null,
                ]);
                $leaseId = $conn->lastInsertId();
                // Update apartment status to Occupied
                $upd = $conn->prepare("UPDATE apartments SET status='Occupied' WHERE id=?");
                $upd->execute([$data['apartment_id']]);
                $conn->commit();
                http_response_code(201);
                echo json_encode(['success' => true, 'message' => 'Lease created', 'id' => $leaseId]);
            } catch (Exception $e) {
                $conn->rollBack();
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;

        case 'PUT':
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $conn->prepare("
                UPDATE leases
                SET apartment_id=?, tenant_id=?, start_date=?, end_date=?, monthly_rent=?, deposit=?, status=?, notes=?
                WHERE id=?
            ");
            $stmt->execute([
                $data['apartment_id'],
                $data['tenant_id'],
                $data['start_date'],
                $data['end_date'],
                $data['monthly_rent'],
                $data['deposit'] ?? 0,
                $data['status']  ?? 'Active',
                $data['notes']   ?? null,
                $id
            ]);
            // If terminated/expired, free up the apartment
            if (in_array($data['status'] ?? '', ['Terminated', 'Expired'])) {
                $upd = $conn->prepare("UPDATE apartments SET status='Available' WHERE id=?");
                $upd->execute([$data['apartment_id']]);
            }
            echo json_encode(['success' => true, 'message' => 'Lease updated']);
            break;

        case 'DELETE':
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            // Get apartment_id first
            $sel = $conn->prepare("SELECT apartment_id FROM leases WHERE id=?");
            $sel->execute([$id]);
            $lease = $sel->fetch();
            $stmt = $conn->prepare("DELETE FROM leases WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                if ($lease) {
                    $upd = $conn->prepare("UPDATE apartments SET status='Available' WHERE id=?");
                    $upd->execute([$lease['apartment_id']]);
                }
                echo json_encode(['success' => true, 'message' => 'Lease deleted']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Lease not found']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
}
?>
