<?php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    exit(0);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Method not allowed"
    ]);
    exit();
}

require_once __DIR__ . "/../lib/DP.php";

$input = $_POST;

if (empty($input)) {
    $jsonInput = json_decode(file_get_contents("php://input"), true);
    $input = is_array($jsonInput) ? $jsonInput : [];
}

$name = trim((string)($input["name"] ?? ""));
$email = trim((string)($input["email"] ?? ""));
$phone = trim((string)($input["phone"] ?? ""));
$password = trim((string)($input["password"] ?? ""));
$confirmPassword = trim((string)($input["confirm_password"] ?? ""));
$errors = [];

if ($name === "") {
    $errors["name"] = "Name is required";
}

if ($email === "") {
    $errors["email"] = "Email is required";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors["email"] = "Email format is invalid";
}

if ($phone === "") {
    $errors["phone"] = "Phone is required";
}

if ($password === "") {
    $errors["password"] = "Password is required";
} elseif (strlen($password) < 6) {
    $errors["password"] = "Password must contain at least 6 characters";
}

if ($confirmPassword === "") {
    $errors["confirm_password"] = "Password confirmation is required";
} elseif ($password !== $confirmPassword) {
    $errors["confirm_password"] = "Password confirmation does not match";
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        "status" => "error",
        "message" => "Validation failed",
        "errors" => $errors
    ]);
    exit();
}

$existingUsers = DP::run_query(
    "SELECT id FROM users WHERE name = ? OR email = ?",
    [$name, $email],
    2
);

if ($existingUsers === null) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database query failed"
    ]);
    exit();
}

if (count($existingUsers) > 0) {
    http_response_code(409);
    echo json_encode([
        "status" => "error",
        "message" => "Name or email already exists"
    ]);
    exit();
}

$insertedId = DP::run_query(
    "INSERT INTO users(name, email, password, phone) VALUES(?, ?, ?, ?)",
    [$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone],
    3
);

if (!$insertedId) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Registration failed"
    ]);
    exit();
}

http_response_code(201);
echo json_encode([
    "status" => "ok",
    "message" => "Registration successful",
    "data" => [
        "id" => (int)$insertedId,
        "name" => $name,
        "email" => $email,
        "phone" => $phone
    ]
]);
