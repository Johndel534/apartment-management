<?php
// api/tenants.php — CRUD for tenants

function handleTenants($method, $id) {
    $db   = new Database();
    $conn = $db->getConnection();

    switch ($method) {
        case 'GET':
            if ($id) {
                $stmt = $conn->prepare("SELECT * FROM tenants WHERE id = ?");
                $stmt->execute([$id]);
                $tenant = $stmt->fetch();
                if ($tenant) {
                    echo json_encode(['success' => true, 'data' => $tenant]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Tenant not found']);
                }
            } else {
                // Optional search by name
                $search = $_GET['search'] ?? null;
                if ($search) {
                    $like = "%$search%";
                    $stmt = $conn->prepare("
                        SELECT * FROM tenants
                        WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ?
                        ORDER BY last_name, first_name
                    ");
                    $stmt->execute([$like, $like, $like]);
                } else {
                    $stmt = $conn->prepare("SELECT * FROM tenants ORDER BY last_name, first_name");
                    $stmt->execute();
                }
                $tenants = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $tenants, 'count' => count($tenants)]);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            $required = ['first_name', 'last_name', 'email', 'phone'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
                    return;
                }
            }
            $stmt = $conn->prepare("
                INSERT INTO tenants (first_name, last_name, email, phone, id_type, id_number, emergency_contact)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                $data['phone'],
                $data['id_type']            ?? null,
                $data['id_number']          ?? null,
                $data['emergency_contact']  ?? null,
            ]);
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Tenant created', 'id' => $conn->lastInsertId()]);
            break;

        case 'PUT':
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $conn->prepare("
                UPDATE tenants
                SET first_name=?, last_name=?, email=?, phone=?, id_type=?, id_number=?, emergency_contact=?
                WHERE id=?
            ");
            $stmt->execute([
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                $data['phone'],
                $data['id_type']           ?? null,
                $data['id_number']         ?? null,
                $data['emergency_contact'] ?? null,
                $id
            ]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Tenant updated']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Tenant not found or no changes']);
            }
            break;

        case 'DELETE':
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            $stmt = $conn->prepare("DELETE FROM tenants WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Tenant deleted']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Tenant not found']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
}
?>
