<?php
include_once('config_admin.php');
session_start();

/* =============================
   RATE LIMIT - GIỚI HẠN REQUEST
   50.000 request / session
============================= */
$LIMIT_REQUEST = 1000;

if (!isset($_SESSION['request_count'])) {
    $_SESSION['request_count'] = 0;
}
$_SESSION['request_count']++;

if ($_SESSION['request_count'] > $LIMIT_REQUEST) {
    http_response_code(429); // Too Many Requests
    echo json_encode(["statusCode" => 429]);
    exit();
}

/* =============================
   KIỂM TRA ĐĂNG NHẬP ADMIN
============================= */
if (!isset($_SESSION["isLoggedIn"]) || $_SESSION["isLoggedIn"] !== true) {
    header("location:admin_login.php");
    exit();
}

/* =============================
   KHỞI TẠO BIẾN
============================= */
$msg_success = "";

$name = $name_desc = $image = $price = $count = $name_type = "";
$name_err = $name_desc_err = $image_err = $price_err = $count_err = $name_type_err = "";

$id = "";
$thao_tac = "";

/* =============================
   XỬ LÝ REQUEST POST (AJAX)
============================= */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Lấy thao tác (Thêm / Sửa / Xoá)
    $thao_tac = isset($_POST["thao_tac"]) ? trim($_POST["thao_tac"]) : "";

    /* =============================
       1. XÓA SẢN PHẨM
    ============================= */
    if (!empty($_POST["id"]) && $thao_tac == "Xóa") {

        $id = (int)trim($_POST["id"]);

        $delete = DP::run_query(
            "UPDATE sanphams SET da_xoa = 1 WHERE id = ?",
            [$id],
            1
        );

        if ($delete !== false) {
            echo json_encode([
                "statusCode" => 200,
                "id"         => $id
            ]);
            exit();
        } else {
            echo json_encode(["statusCode" => 201]);
            exit();
        }
    }

    /* =============================
       2. KIỂM TRA TÊN SẢN PHẨM
    ============================= */
    if (empty(trim($_POST["name"] ?? ""))) {
        $name_err = "Vui lòng không để trống tên sản phẩm";
    } else {
        $name = trim($_POST["name"]);
    }

    /* =============================
       3. KIỂM TRA SỐ LƯỢNG
    ============================= */
    if (trim($_POST["count"] ?? "") === "") {
        $count_err = "Vui lòng không để trống số lượng sản phẩm";
    } else {
        $count = (int)trim($_POST["count"]);
        if ($count < 0) {
            $count_err = "Số lượng sản phẩm không được âm";
        }
    }

    /* =============================
       4. KIỂM TRA MÔ TẢ
    ============================= */
    if (empty(trim($_POST["name_desc"] ?? ""))) {
        $name_desc_err = "Vui lòng không để trống mô tả sản phẩm";
    } else {
        $name_desc = trim($_POST["name_desc"]);
    }

    /* =============================
       5. KIỂM TRA LOẠI SẢN PHẨM
    ============================= */
    if (empty(trim($_POST["name_type"] ?? ""))) {
        $name_type_err = "Vui lòng không để trống id loại sản phẩm";
    } else {
        $name_type = trim($_POST["name_type"]);

        if ($name_type_err === "") {
            $checkLoai = DP::run_query(
                "SELECT id FROM loaisanphams WHERE id = ? AND da_xoa = 0",
                [$name_type],
                2
            );

            if (count($checkLoai) == 0) {
                $name_type_err = "Loại sản phẩm không tồn tại.";
            }
        }
    }

    /* =============================
       6. KIỂM TRA GIÁ
    ============================= */
    if (trim($_POST["price"] ?? "") === "") {
        $price_err = "Vui lòng không để trống đơn giá sản phẩm";
    } else {
        $price = (int)trim($_POST["price"]);
        if ($price < 0) {
            $price_err = "Đơn giá sản phẩm không được âm";
        }
    }

    /* =============================
       7. XỬ LÝ ẢNH
    ============================= */
    $valid_extension = ['jpeg', 'jpg', 'png', 'JPG', 'PNG', 'JPEG'];

    if (!isset($_POST["image_url"]) || empty($_POST["image_url"])) {

        if (!isset($_FILES['image']) || $_FILES['image']['size'] == 0) {
            $image_err = "Vui lòng tải ảnh lên";
        } else {

            $code = md5(mt_rand(10, 1000));
            $size = $_FILES['image']['size'];
            $ext  = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if ($size > 2097152) {
                $image_err = "Kích thước tập tin ảnh phải nhỏ hơn hoặc bằng 2mb.";
            } elseif (!in_array($ext, $valid_extension)) {
                $image_err = "Đuôi tệp không hợp lệ.";
            } else {

                if (!empty($_POST["id"])) {
                    $old_image = DP::run_query(
                        "SELECT hinh_anh FROM sanphams WHERE id = ?",
                        [(int)$_POST["id"]],
                        2
                    );

                    if (count($old_image) > 0) {
                        $old_file = "../img/img-admin/product/" . $old_image[0]['hinh_anh'];
                        if (file_exists($old_file)) {
                            unlink($old_file);
                        }
                    }
                }

                $file_name = $code . '.' . $ext;
                move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    "../img/img-admin/product/" . $file_name
                );
                $image = $file_name;
            }
        }
    } else {
        $image = trim($_POST["image_url"]);
    }

    /* =============================
       8. KIỂM TRA TRÙNG TÊN
    ============================= */
    $id = isset($_POST["id"]) ? (int)$_POST["id"] : -1;

    if ($name_err === "") {
        $isExist = DP::run_query(
            "SELECT id FROM sanphams WHERE ten_san_pham = ? AND id != ? AND da_xoa = 0",
            [$name, $id],
            2
        );

        if (count($isExist) > 0) {
            $name_err = "Tên sản phẩm này đã tồn tại.";
        }
    }

    /* =============================
       9. NẾU CÓ LỖI → JSON 202
    ============================= */
    if (
        !empty($name_err)      ||
        !empty($name_desc_err) ||
        !empty($image_err)     ||
        !empty($price_err)     ||
        !empty($count_err)     ||
        !empty($name_type_err)
    ) {
        echo json_encode([
            "statusCode"      => 202,
            "name_err"        => $name_err,
            "name_desc_err"   => $name_desc_err,
            "image_err"       => $image_err,
            "price_err"       => $price_err,
            "count_err"       => $count_err,
            "name_type_err"   => $name_type_err
        ]);
        exit();
    }

    /* =============================
       10. THÊM SẢN PHẨM
    ============================= */
    if ($thao_tac == "Thêm") {

        $insert = DP::run_query(
            "INSERT INTO sanphams
                (ten_san_pham, admin_id, loai_san_pham_id, mo_ta_san_pham, so_luong, don_gia, hinh_anh)
             VALUES(?,?,?,?,?,?,?)",
            [
                $name,
                (int)$_SESSION["id"],
                (int)$name_type,
                $name_desc,
                (int)$count,
                (int)$price,
                $image
            ],
            3
        );

        if ($insert > 0) {
            echo json_encode([
                "statusCode"  => 200,
                "id"          => $insert,
                "name"        => $name,
                "name_desc"   => $name_desc,
                "name_type"   => $name_type,
                "image"       => $image,
                "price"       => $price,
                "count"       => $count,
                "created_at"  => date('Y-m-d H-i-s')
            ]);
            exit();
        }

        echo json_encode(["statusCode" => 201]);
        exit();
    }

    /* =============================
       11. SỬA SẢN PHẨM
    ============================= */
    if ($thao_tac == "Sửa") {

        $checkID = DP::run_query(
            "SELECT id FROM sanphams WHERE id = ? AND da_xoa = 0",
            [$id],
            2
        );

        if (count($checkID) == 0) {
            echo json_encode([
                "statusCode" => 203,
                "msg"        => "ID sản phẩm không tồn tại hoặc đã bị xoá."
            ]);
            exit();
        }

        $update = DP::run_query(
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
                (int)$_SESSION["id"],
                (int)$name_type,
                $name_desc,
                (int)$count,
                (int)$price,
                $image,
                (int)$id
            ],
            1
        );

        if ($update !== false) {
            echo json_encode([
                "statusCode"  => 200,
                "id"          => $id,
                "name"        => $name,
                "name_desc"   => $name_desc,
                "name_type"   => $name_type,
                "image"       => $image,
                "price"       => $price,
                "count"       => $count,
                "created_at"  => date('Y-m-d H-i-s')
            ]);
            exit();
        }

        echo json_encode(["statusCode" => 201]);
        exit();
    }

    echo json_encode(["statusCode" => 400, "msg" => "Thao tác không hợp lệ"]);
    exit();
}

/* =============================
   LOAD GIAO DIỆN
============================= */
$_isSanPham = true;
include_once($level_config_layout.'layout.php');
?>
