<?php  
class DP {
    // 🔹 Phương thức kết nối CSDL
    private static function connect_DB() {
        $host = 'localhost';
        $dbname = 'file_tao_csdl_web_ban_hang'; // thêm tên CSDL của bạn
        $us = 'root';
        $pass = '';

        try {
            // Kết nối PDO
            $conn = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $us,
                $pass,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_PERSISTENT => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                )
            );
            return $conn;
        } 
        // Sửa sai chính tả "PDOExecption" → "PDOException"
        catch (PDOException $e) {
            echo '<script>alert("Kết nối thất bại: ' . $e->getMessage() . '");</script>';
            return null;
        }
    }

    //Xác định kiểu dữ liệu của tham số
    private static function get_type($var) {
        switch (gettype($var)) {
            case 'integer': return PDO::PARAM_INT;
            case 'boolean': return PDO::PARAM_BOOL;
            case 'NULL': return PDO::PARAM_NULL;
            default: return PDO::PARAM_STR;
        }
    }

    //Thực thi truy vấn
    // $type:
    // 1 = không trả về dữ liệu (INSERT/UPDATE/DELETE)
    // 2 = SELECT (trả về danh sách)
    // 3 = trả về ID vừa thêm
    public static function run_query($query, $paras = [], $type = 1) {
        try {
            $con = DP::connect_DB(); 
            if ($con == null) return null;

            $stmt = $con->prepare($query);

            foreach ($paras as $key => $para) {
                $stmt->bindValue($key + 1, $para, DP::get_type($para));
            }

            $stmt->execute();

            $result = null;
            switch ($type) {
                case 1: $result = true; break;
                case 2: $result = $stmt->fetchAll(PDO::FETCH_ASSOC); break;
                case 3: $result = $con->lastInsertId(); break;
            }

            $con = null;
            return $result;

        } catch (PDOException $e) {
            // Sửa lỗi cú pháp ở dòng alert
            echo '<script>alert("Lỗi truy vấn: ' . $e->getMessage() . '");</script>';
            return null;
        }
    }
}
?>
