<?php

class ProductSearchService
{
    public static function normalizeKeyword($keyword)
    {
        return trim((string)$keyword);
    }

    public static function buildSearchQuery($keyword, $categoryId = null)
    {
        $keyword = self::normalizeKeyword($keyword);
        $sql = "SELECT * FROM sanphams WHERE da_xoa = 0";
        $params = [];

        if ($categoryId !== null && $categoryId !== '') {
            $sql .= " AND loai_san_pham_id = ?";
            $params[] = (int)$categoryId;
        }

        if ($keyword !== '') {
            $sql .= " AND ten_san_pham LIKE ?";
            $params[] = "%" . $keyword . "%";
        }

        $sql .= " ORDER BY id DESC";

        return [
            "sql" => $sql,
            "params" => $params
        ];
    }

    public static function makeResponse($rows, $keyword)
    {
        $rows = is_array($rows) ? $rows : [];

        return [
            "status" => "ok",
            "keyword" => self::normalizeKeyword($keyword),
            "count" => count($rows),
            "data" => $rows
        ];
    }
}

