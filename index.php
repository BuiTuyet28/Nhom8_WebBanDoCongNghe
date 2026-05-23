<?php
    include_once('config_user.php');
    $_isUserIndexPage = true;
    session_start();

    // Biến lưu dữ liệu
    $id = $name = $price = $count = $money = $image = "";
    
    // Biến lỗi
    $comment = "";
    $comment_err = "";
    $id_err = $name_err = $price_err = $count_err = $money_err = $image_err = "";

    if($_SERVER["REQUEST_METHOD"] == "POST"){

        // =========================
        // 1) TÍNH NĂNG GIỎ HÀNG
        // =========================
        if(!isset($_POST["comment"])) {

            // --- kiểm tra id sản phẩm ---
            if(!isset($_POST["id_san_pham"]) || trim($_POST["id_san_pham"]) === ""){
                $id_err = "Vui lòng không để trống id sản phẩm.";
            } else {
                $id = trim($_POST["id_san_pham"]);
            }

            // --- kiểm tra tên sản phẩm ---
            if(!isset($_POST["name"]) || trim($_POST["name"]) === ""){
                $name_err = "Vui lòng không để trống tên sản phẩm.";
            } else {
                $name = trim($_POST["name"]);
            }

            // --- kiểm tra số lượng ---
            if(!isset($_POST["count"]) || trim($_POST["count"]) === ""){
                $count_err = "Vui lòng không để trống số lượng sản phẩm.";
            } else {
                $count = (int)trim($_POST["count"]);
            }

            // --- kiểm tra giá ---
            if(!isset($_POST["price"]) || trim($_POST["price"]) === ""){
                $price_err = "Vui lòng không để trống đơn giá sản phẩm.";
            } else {
                $price = (int)trim($_POST["price"]);
            }

            // --- kiểm tra ảnh ---
            if(!isset($_POST["image"]) || trim($_POST["image"]) === ""){
                $image_err = "Vui lòng không để trống tên file hình ảnh.";
            } else {
                $image = trim($_POST["image"]);
            }

            // --- nếu không lỗi ---
            if(empty($id_err) && empty($name_err) && empty($count_err) && empty($price_err) && empty($image_err)){
                $money = $count * $price;

                $newItem = array(
                    "id_san_pham" => $id,
                    "name"        => $name,
                    "price"       => $price,
                    "count"       => $count,
                    "money"       => $money,
                    "image"       => $image
                );

                // Kiểm tra sản phẩm đã tồn tại trong giỏ chưa
                $found = false;
                $i = 0;

                if(!isset($_SESSION["cart"])){
                    $_SESSION["cart"] = [];
                }

                foreach($_SESSION["cart"] as $cart) {
                    if($cart["name"] == $newItem["name"]) {
                        // cập nhật số lượng
                        $cart["count"] = $cart["count"] + $newItem["count"];
                        $cart["money"] = $cart["count"] * $cart["price"];
                        
                        $_SESSION["cart"][$i]["count"] = $cart["count"];
                        $_SESSION["cart"][$i]["money"] = $cart["money"];
                        
                        $found = true;
                        break;
                    }
                    $i++;
                }

                // nếu chưa có → thêm mới
                if(!$found) {
                    $_SESSION["cart"][] = $newItem;
                }

                echo json_encode(array("statusCode" => 200));
                exit();
            } 
            else {
                echo json_encode(array("statusCode" => 201));
                exit();
            }
        }

        // =========================
        // 2) TÍNH NĂNG BÌNH LUẬN
        // =========================
        else {
            if(!isset($_POST["comment"]) || trim($_POST["comment"]) === ""){
                $comment_err = "Vui lòng nhập nội dung bình luận.";
            } else {

                $id = (int)($_POST["san_pham_id"] ?? -1);
                $comment = trim($_POST["comment"]);

                if(empty($comment_err)) {
                    $insert_comment = DP::run_query(
                        "insert into binhluans(user_id, san_pham_id, noi_dung_binh_luan) values (?, ?, ?)",
                        [(int)$_SESSION["id"], $id, $comment],
                        3
                    );

                    if($insert_comment) {
                        $commentData = DP::run_query(
                            "select binhluans.id as 'id', name, photo, noi_dung_binh_luan as 'comment'
                             from users, binhluans 
                             where binhluans.id = ? and binhluans.user_id = users.id",
                            [$insert_comment],
                            2
                        );

                        echo json_encode(array(
                            "id"      => $commentData[0]["id"],
                            "name"    => $commentData[0]["name"],
                            "photo"   => $commentData[0]["photo"],
                            "comment" => $commentData[0]["comment"],
                            "time"    => date('Y-m-d H:i:s', time())
                        ));
                        exit();
                    }
                }
            }
        }
    }

    // Giao diện người dùng
    include_once($level_config_layout.'layout.php');
?>
