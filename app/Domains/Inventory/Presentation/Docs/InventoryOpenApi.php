<?php

namespace App\Domains\Inventory\Presentation\Docs;

use OpenApi\Attributes as OA;

#[OA\Tag(
    name: "Catalog - Inventories",
    description: "API Endpoints for managing and viewing product inventories, stock adjustments, and audit history"
)]
class InventoryOpenApi
{
    #[OA\Get(
        path: "/api/v1/admin/inventories",
        tags: ["Catalog - Inventories"],
        summary: "List, search and filter inventories (Admin Only)",
        description: "Each item reports its stock movement count. Empty parameters are ignored. low_stock compares the stock with the threshold stored on each inventory row.",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(name: "page", in: "query", required: false, description: "Page number", schema: new OA\Schema(type: "integer", example: 1, minimum: 1)),
            new OA\Parameter(name: "per_page", in: "query", required: false, description: "Items per page (default 15)", schema: new OA\Schema(type: "integer", example: 15, minimum: 1, maximum: 100)),
            new OA\Parameter(name: "search", in: "query", required: false, description: "Matches the product name, case-insensitive. Maximum 100 characters", schema: new OA\Schema(type: "string", example: "hammer", maxLength: 100)),
            new OA\Parameter(name: "low_stock", in: "query", required: false, description: "1 returns items whose stock is below their own low stock threshold, 0 returns items at or above it", schema: new OA\Schema(type: "integer", enum: [0, 1])),
            new OA\Parameter(name: "out_of_stock", in: "query", required: false, description: "1 returns items with zero stock, 0 returns items with stock", schema: new OA\Schema(type: "integer", enum: [0, 1])),
            new OA\Parameter(name: "sort", in: "query", required: false, description: "Sort column (default created_at)", schema: new OA\Schema(type: "string", enum: ["stock_quantity", "created_at", "updated_at"])),
            new OA\Parameter(name: "direction", in: "query", required: false, description: "Sort direction (default desc)", schema: new OA\Schema(type: "string", enum: ["asc", "desc"]))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful operation",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "تم استرجاع قائمة المخزون بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 422, description: "Validation error - an unknown sort column, per_page above 100 or a non boolean flag")
        ]
    )]
    #[OA\Get(
        path: "/api/v1/admin/inventories/{id}",
        tags: ["Catalog - Inventories"],
        summary: "Get inventory details with its product and stock movements (Admin Only)",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id", 
                in: "path", 
                required: true, 
                schema: new OA\Schema(type: "string", format: "ulid", example: "01H4Z3ABC1234567890ABCDEFG")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Successful operation"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 404, description: "Inventory not found")
        ]
    )]
    #[OA\Patch(
        path: "/api/v1/admin/inventories/{id}",
        tags: ["Catalog - Inventories"],
        summary: "Update inventory metadata such as reserved quantity (Admin Only)",
        description: "stock_quantity is prohibited here. Use the adjust endpoint so that every change is logged as a stock movement.",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id", 
                in: "path", 
                required: true, 
                schema: new OA\Schema(type: "string", format: "ulid", example: "01H4Z3ABC1234567890ABCDEFG")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "reserved_quantity", type: "integer", example: 5)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Inventory metadata updated successfully"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 404, description: "Inventory not found"),
            new OA\Response(
                response: 422, 
                description: "Unprocessable Entity - Validation Error or Prohibited Field",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "status_code", type: "integer", example: 422),
                        new OA\Property(property: "message", type: "string", example: "فشل في التحقق من صحة البيانات المدخلة."),
                        new OA\Property(
                            property: "errors",
                            type: "object",
                            example: ["stock_quantity" => ["لا يمكن تعديل المخزون الفعلي من هنا."]]
                        )
                    ]
                )
            ),
        ]
    )]
    #[OA\Post(
        path: "/api/v1/admin/inventories/{id}/adjust",
        tags: ["Catalog - Inventories"],
        summary: "Adjust physical stock (In / Out) and log movement (Admin Only)",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id", 
                in: "path", 
                required: true, 
                schema: new OA\Schema(type: "string", format: "ulid", example: "01H4Z3ABC1234567890ABCDEFG")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["type", "quantity", "notes"],
                properties: [
                    new OA\Property(property: "type", type: "string", enum: ["in", "out"], example: "in"),
                    new OA\Property(property: "quantity", type: "integer", minimum: 1, example: 50),
                    new OA\Property(property: "notes", type: "string", example: "شحنة توريد جديدة من المصنع"),
                    new OA\Property(property: "reference_id", type: "string", example: "PO-9988")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Stock adjusted and movement logged successfully"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 404, description: "Inventory not found"),
            new OA\Response(
                response: 422, 
                description: "Unprocessable Entity - Validation error, or insufficient stock for 'out' adjustment",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "status_code", type: "integer", example: 422),
                        new OA\Property(property: "message", type: "string", example: "لا يمكن إخراج كمية أكبر من المخزون المتاح.")
                    ]
                )
            )
        ]
    )]
    #[OA\Get(
        path: "/api/v1/admin/inventories/{id}/movements",
        tags: ["Catalog - Inventories"],
        summary: "View stock movement audit history (Admin Only)",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "id", 
                in: "path", 
                required: true, 
                schema: new OA\Schema(type: "string", format: "ulid", example: "01H4Z3ABC1234567890ABCDEFG")
            ),
            new OA\Parameter(name: "page", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 1))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful operation",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "تم استرجاع سجل حركات المخزون بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 404, description: "Inventory not found")
        ]
    )]
    public function definitions()
    {
        // Placeholder method for structural attribute grouping
    }
}