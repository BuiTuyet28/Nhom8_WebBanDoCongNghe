<?php

use PHPUnit\Framework\TestCase;

final class ProductSearchServiceTest extends TestCase
{
    public function testNormalizeKeywordTrimsWhitespace()
    {
        $this->assertSame("ao thun", ProductSearchService::normalizeKeyword("  ao thun  "));
    }

    public function testBuildSearchQueryWithoutKeywordReturnsAllActiveProducts()
    {
        $query = ProductSearchService::buildSearchQuery("");

        $this->assertSame(
            "SELECT * FROM sanphams WHERE da_xoa = 0 ORDER BY id DESC",
            $query["sql"]
        );
        $this->assertSame([], $query["params"]);
    }

    public function testBuildSearchQueryWithKeywordAddsLikeCondition()
    {
        $query = ProductSearchService::buildSearchQuery("ao");

        $this->assertSame(
            "SELECT * FROM sanphams WHERE da_xoa = 0 AND ten_san_pham LIKE ? ORDER BY id DESC",
            $query["sql"]
        );
        $this->assertSame(["%ao%"], $query["params"]);
    }

    public function testBuildSearchQueryWithCategoryAndKeyword()
    {
        $query = ProductSearchService::buildSearchQuery("quan", 3);

        $this->assertSame(
            "SELECT * FROM sanphams WHERE da_xoa = 0 AND loai_san_pham_id = ? AND ten_san_pham LIKE ? ORDER BY id DESC",
            $query["sql"]
        );
        $this->assertSame([3, "%quan%"], $query["params"]);
    }

    public function testMakeResponseReturnsCountAndData()
    {
        $rows = [
            ["id" => 1, "ten_san_pham" => "Ao thun"],
            ["id" => 2, "ten_san_pham" => "Ao khoac"]
        ];

        $response = ProductSearchService::makeResponse($rows, " ao ");

        $this->assertSame("ok", $response["status"]);
        $this->assertSame("ao", $response["keyword"]);
        $this->assertSame(2, $response["count"]);
        $this->assertSame($rows, $response["data"]);
    }
}

