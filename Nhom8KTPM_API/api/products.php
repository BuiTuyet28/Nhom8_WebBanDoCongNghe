<?php
// API để test bằng Postman / JMeter: api/products.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    exit(0);
}

require_once __DIR__ . "/../lib/DP.php";
session_start();

/* =============================
   RATE LIMIT – 500 REQUEST / TEST
   Reset nếu idle 5 giây
============================= */

$LIMIT_REQUEST = 500;
$IDLE_RESET_SECONDS = 5;
$file = __DIR__ . '/rate_limit_idle.json';

$now = time();

// Nếu chưa có file → tạo
if (!file_exists($file)) {
    file_put_contents($file, json_encode([
        'count' => 0,
        'last_request' => $now
    ]), LOCK_EX);
}

$data = json_decode(file_get_contents($file), true);

// Nếu đã idle ≥ 5s → reset (kết thúc test cũ)
if ($now - $data['last_request'] >= $IDLE_RESET_SECONDS) {
    $data['count'] = 0;
}

// Tăng request cho test hiện tại
$data['count']++;
$data['last_request'] = $now;

file_put_contents($file, json_encode($data), LOCK_EX);

// Quá 500 → chặn
if ($data['count'] > $LIMIT_REQUEST) {
    http_response_code(429);
    echo json_encode([
        'status' => 'error',
        'message' => 'Too many requests',
        'limit' => $LIMIT_REQUEST
    ]);
    exit();
}

/* ===== END RATE LIMIT ===== */

$method = $_SERVER['REQUEST_METHOD'];

/* =============================
   GET PRODUCTS
============================= */
if ($method === 'GET') {

    http_response_code(200); // 🟢 OK

    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = (int)$_GET['id'];
        $row = DP::run_query(
            "SELECT * FROM sanphams WHERE id = ? AND da_xoa = 0",
            [$id],
            2
        );

        if ($row && count($row) > 0) {
            echo json_encode(['status' => 'ok', 'data' => $row[0]]);
        } else {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Product not found']);
        }
    } else {
        $rows = DP::run_query(
            "SELECT * FROM sanphams WHERE da_xoa = 0 ORDER BY id DESC",
            [],
            2
        );
        echo json_encode([
            'status' => 'ok',
            'count'  => count($rows),
            'data'   => $rows
        ]);
    }
    exit();
}

/* =============================
   POST: CREATE / UPDATE / DELETE
============================= */
if ($method === 'POST') {

    // Ưu tiên Form Data → JSON
    $input = $_POST;
    if (empty($input)) {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
    }

    if (!isset($input['action'])) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Missing action'
        ]);
        exit();
    }

    $action = $input['action'];

    /* ===== DELETE ===== */
    if ($action === 'delete') {

        if (!isset($input['id']) || !is_numeric($input['id'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing id']);
            exit();
        }

        $id = (int)$input['id'];
        $res = DP::run_query(
            "UPDATE sanphams SET da_xoa = 1 WHERE id = ?",
            [$id],
            1
        );

        http_response_code($res ? 200 : 500);
echo json_encode([
            'status'  => $res ? 'ok' : 'error',
            'message' => $res ? 'Deleted' : 'Delete failed'
        ]);
        exit();
    }

    /* ===== CREATE / UPDATE ===== */
    if ($action === 'create' || $action === 'update') {

        $name       = trim($input['name'] ?? '');
        $price      = (int)($input['price'] ?? 0);
        $count      = (int)($input['count'] ?? 0);
        $name_desc  = trim($input['name_desc'] ?? '');
        $name_type  = (int)($input['name_type'] ?? 0);
        $image      = trim($input['image'] ?? '');

        if ($name === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'name required']);
            exit();
        }

        /* ===== CREATE ===== */
        if ($action === 'create') {

            $res = DP::run_query(
                "INSERT INTO sanphams (
                    ten_san_pham,
                    admin_id,
                    loai_san_pham_id,
                    mo_ta_san_pham,
                    so_luong,
                    don_gia,
                    hinh_anh,
                    ngay_dang,
                    da_xoa
                ) VALUES (?,?,?,?,?,?,?,?,?)",
                [
                    $name,
                    1,
                    $name_type,
                    $name_desc,
                    $count,
                    $price,
                    $image,
                    date("Y-m-d H:i:s"),
                    0
                ],
                3
            );

            if ($res > 0) {
                http_response_code(200);
                echo json_encode([
                    'status'  => 'ok',
                    'message' => 'Created',
                    'id'      => $res
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Create failed'
                ]);
            }
            exit();
        }

        /* ===== UPDATE ===== */
        if ($action === 'update') {

            if (!isset($input['id']) || !is_numeric($input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Missing id for update'
                ]);
                exit();
            }

            $id = (int)$input['id'];

            $res = DP::run_query(
                "UPDATE sanphams SET 
                    ten_san_pham = ?, 
                    admin_id = ?, 
                    loai_san_pham_id = ?, 
                    mo_ta_san_pham = ?, 
                    so_luong = ?, 
                    don_gia = ?, 
                    hinh_anh = ?
                 WHERE id = ?",
                [
                    $name,
                    1,
                    $name_type,
                    $name_desc,
                    $count,
$price,
                    $image,
                    $id
                ],
                1
            );

            http_response_code($res ? 200 : 500);
            echo json_encode([
                'status'  => $res ? 'ok' : 'error',
                'message' => $res ? 'Updated' : 'Update failed'
            ]);
            exit();
        }
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
    exit();
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);