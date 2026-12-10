<?php

namespace App\Domains\Catalog\Presentation\Docs;

use OpenApi\Attributes as OA;

#[OA\Tag(
    name: "Catalog - Products",
    description: "API Endpoints for managing and viewing catalog products"
)]
class ProductOpenApi
{
    #[OA\Get(
        path: "/api/v1/products",
        tags: ["Catalog - Products"],
        summary: "List, search and filter products (Public)",
        description: "Without any filter the first pages are served from a 10 minute cache that is cleared whenever a product or category changes. Filtered requests always read the database. Empty parameters are ignored.",
        parameters: [
            new OA\Parameter(name: "page", in: "query", required: false, description: "Page number", schema: new OA\Schema(type: "integer", example: 1, minimum: 1)),
            new OA\Parameter(name: "per_page", in: "query", required: false, description: "Items per page (default 15)", schema: new OA\Schema(type: "integer", example: 15, minimum: 1, maximum: 100)),
            new OA\Parameter(name: "search", in: "query", required: false, description: "Matches the product name or description, case-insensitive. Maximum 100 characters", schema: new OA\Schema(type: "string", example: "hammer", maxLength: 100)),
            new OA\Parameter(name: "category_id", in: "query", required: false, description: "Only products of this category", schema: new OA\Schema(type: "string", format: "ulid", example: "01H4Z3ABC1234567890ABCDEFG")),
            new OA\Parameter(name: "min_price", in: "query", required: false, description: "Minimum price, inclusive", schema: new OA\Schema(type: "number", format: "float", minimum: 0, example: 10)),
            new OA\Parameter(name: "max_price", in: "query", required: false, description: "Maximum price, inclusive. Must not be below min_price", schema: new OA\Schema(type: "number", format: "float", minimum: 0, example: 100)),
            new OA\Parameter(name: "in_stock", in: "query", required: false, description: "1 returns only products with stock, 0 returns only sold out products", schema: new OA\Schema(type: "integer", enum: [0, 1])),
            new OA\Parameter(name: "is_active", in: "query", required: false, description: "1 returns only active products, 0 only inactive ones", schema: new OA\Schema(type: "integer", enum: [0, 1])),
            new OA\Parameter(name: "sort", in: "query", required: false, description: "Sort column (default created_at)", schema: new OA\Schema(type: "string", enum: ["price", "name", "created_at"])),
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
                        new OA\Property(property: "message", type: "string", example: "تم استرجاع قائمة المنتجات بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 422, description: "Validation error - an unknown sort column, per_page above 100, a negative or reversed price range, or a non boolean flag")
        ]
    )]
    #[OA\Get(
        path: "/api/v1/products/{id}",
        tags: ["Catalog - Products"],
        summary: "Get product details with relations (Public)",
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
            new OA\Response(response: 404, description: "Product not found")
        ]
    )]
    #[OA\Post(
        path: "/api/v1/admin/products",
        tags: ["Catalog - Products"],
        summary: "Create a new product with an empty inventory (Admin Only)",
        description: "An inventory row with 0 stock is created together with the product. Add stock afterwards with the inventory adjust endpoint. When is_active is not sent it defaults to false because the new product has no stock.",
        security: [["sanctum" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["category_id", "name", "price"],
                properties: [
                    new OA\Property(property: "category_id", type: "string", example: "01H4Z3ABC1234567890ABCDEFG"),
                    new OA\Property(property: "name", type: "string", example: "Wireless Mouse"),
                    new OA\Property(property: "description", type: "string", example: "Ergonomic wireless mouse with USB receiver"),
                    new OA\Property(property: "price", type: "number", format: "float", example: 29.99),
                    new OA\Property(property: "is_active", type: "boolean", example: true)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Product created successfully"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 422, description: "Validation error")
        ]
    )]
    #[OA\Patch(
        path: "/api/v1/admin/products/{id}",
        tags: ["Catalog - Products"],
        summary: "Partially update a product (Admin Only)",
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
                    new OA\Property(property: "category_id", type: "string", example: "01H4Z3ABC1234567890ABCDEFG"),
                    new OA\Property(property: "name", type: "string", example: "Updated Wireless Mouse"),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "New description"),
                    new OA\Property(property: "price", type: "number", format: "float", example: 24.99),
                    new OA\Property(property: "is_active", type: "boolean", example: true)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Product updated successfully"),
            new OA\Response(response: 422, description: "Validation error"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 404, description: "Product not found")
        ]
    )]
    #[OA\Delete(
        path: "/api/v1/admin/products/{id}",
        tags: ["Catalog - Products"],
        summary: "Delete a product (Admin Only)",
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
            new OA\Response(response: 200, description: "Product deleted successfully"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 404, description: "Product not found"),
            new OA\Response(response: 422, description: "Unprocessable Entity - Cannot delete a product that is linked to orders")
        ]
    )]
    public function definitions()
    {
        // Placeholder method for structural attribute grouping
    }
}