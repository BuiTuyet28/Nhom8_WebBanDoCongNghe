<?php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    exit(0);
}

require_once __DIR__ . "/../lib/DP.php";
require_once __DIR__ . "/../lib/ProductSearchService.php";

$method = $_SERVER["REQUEST_METHOD"];

if ($method !== "GET" && $method !== "POST") {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Method not allowed"
    ]);
    exit();
}

$input = $_GET;

if ($method === "POST") {
    $input = $_POST;

    if (empty($input)) {
        $rawBody = file_get_contents("php://input");
        $jsonInput = json_decode($rawBody, true);

        if (is_array($jsonInput)) {
            $input = $jsonInput;
        }
    }
}

$keyword = ProductSearchService::normalizeKeyword($input["keyword"] ?? "");
$categoryId = $input["category_id"] ?? null;
$query = ProductSearchService::buildSearchQuery($keyword, $categoryId);
$rows = DP::run_query($query["sql"], $query["params"], 2);

if ($rows === null) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Search failed"
    ]);
    exit();
}

http_response_code(200);
echo json_encode(ProductSearchService::makeResponse($rows, $keyword));

