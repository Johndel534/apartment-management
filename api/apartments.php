<?php
// api/apartments.php — CRUD for apartments

function handleApartments($method, $id) {
    $db   = new Database();
    $conn = $db->getConnection();

    switch ($method) {
        case 'GET':
            if ($id) {
                // READ one
                $stmt = $conn->prepare("SELECT * FROM apartments WHERE id = ?");
                $stmt->execute([$id]);
                $apt = $stmt->fetch();
                if ($apt) {
                    echo json_encode(['success' => true, 'data' => $apt]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Apartment not found']);
                }
            } else {
                // READ all — support optional ?status= filter
                $status = $_GET['status'] ?? null;
                if ($status) {
                    $stmt = $conn->prepare("SELECT * FROM apartments WHERE status = ? ORDER BY unit_number");
                    $stmt->execute([$status]);
                } else {
                    $stmt = $conn->prepare("SELECT * FROM apartments ORDER BY unit_number");
                    $stmt->execute();
                }
                $apts = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $apts, 'count' => count($apts)]);
            }
            break;

        case 'POST':
            // CREATE
            $data = json_decode(file_get_contents('php://input'), true);
            $required = ['unit_number', 'floor', 'type', 'area_sqm', 'rent_price'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
                    return;
                }
            }
            $stmt = $conn->prepare("
                INSERT INTO apartments (unit_number, floor, type, area_sqm, rent_price, status, description)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['unit_number'],
                $data['floor'],
                $data['type'],
                $data['area_sqm'],
                $data['rent_price'],
                $data['status']      ?? 'Available',
                $data['description'] ?? null,
            ]);
            $newId = $conn->lastInsertId();
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Apartment created', 'id' => $newId]);
            break;

        case 'PUT':
            // UPDATE
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $conn->prepare("
                UPDATE apartments
                SET unit_number=?, floor=?, type=?, area_sqm=?, rent_price=?, status=?, description=?
                WHERE id=?
            ");
            $stmt->execute([
                $data['unit_number'],
                $data['floor'],
                $data['type'],
                $data['area_sqm'],
                $data['rent_price'],
                $data['status'],
                $data['description'] ?? null,
                $id
            ]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Apartment updated']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Apartment not found or no changes']);
            }
            break;

        case 'DELETE':
            // DELETE
            if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID required']); return; }
            $stmt = $conn->prepare("DELETE FROM apartments WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Apartment deleted']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Apartment not found']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
}
?>
