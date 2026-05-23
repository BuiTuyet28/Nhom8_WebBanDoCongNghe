API for testing with Postman
File: api/products.php

Base URL: http://<your-host>/Nhom8_KTPM/api/products.php

Endpoints:
1) GET /api/products.php
   - List all products (da_xoa = 0)
   - Response: {status:'ok', count:n, data:[{...},...]}

2) GET /api/products.php?id=ID
   - Get single product by id

3) POST /api/products.php
   - Content-Type: application/json
   - Body: {"action":"delete","id":123}
     -> delete (soft delete da_xoa = 1)

   - Body: {"action":"create","name":"A","price":100, "count":5, "name_desc":"...", "name_type":1, "image":""}
     -> create product

   - Body: {"action":"update","id":123,"name":"A","price":100, "count":5, "name_desc":"...", "name_type":1, "image":""}
     -> update product

Notes:
- This API uses existing DP::run_query for DB access. Ensure config in lib/DP.php (host/db/user/pass) is correct.
- CORS enabled for testing.
