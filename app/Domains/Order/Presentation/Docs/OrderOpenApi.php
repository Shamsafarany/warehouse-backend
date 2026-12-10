<?php

namespace App\Domains\Order\Presentation\Docs;

use OpenApi\Attributes as OA;

#[OA\Tag(
    name: "Orders",
    description: "API Endpoints for customer order management, checkout, and administrative status controls"
)]
class OrderOpenApi
{
    #[OA\Get(
        path: "/api/v1/orders/history",
        tags: ["Orders"],
        summary: "Get and filter the customer's own order history (Customer)",
        description: "Only the authenticated customer's orders are ever returned. Empty parameters are ignored.",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(name: "page", in: "query", required: false, description: "Page number", schema: new OA\Schema(type: "integer", example: 1, minimum: 1)),
            new OA\Parameter(name: "status", in: "query", required: false, description: "Only orders with this status", schema: new OA\Schema(type: "string", enum: ["pending", "confirmed", "processing", "shipped", "delivered", "cancelled"])),
            new OA\Parameter(name: "from", in: "query", required: false, description: "First day to include, YYYY-MM-DD, from 00:00:00", schema: new OA\Schema(type: "string", format: "date", example: "2026-02-01")),
            new OA\Parameter(name: "to", in: "query", required: false, description: "Last day to include, YYYY-MM-DD, until 23:59:59. Must not be before from", schema: new OA\Schema(type: "string", format: "date", example: "2026-02-28")),
            new OA\Parameter(name: "sort", in: "query", required: false, description: "Sort column (default created_at)", schema: new OA\Schema(type: "string", enum: ["created_at", "total_amount"])),
            new OA\Parameter(name: "direction", in: "query", required: false, description: "Sort direction (default desc)", schema: new OA\Schema(type: "string", enum: ["asc", "desc"])),
            new OA\Parameter(name: "per_page", in: "query", required: false, description: "Items per page (default 15)", schema: new OA\Schema(type: "integer", example: 15, minimum: 1, maximum: 100))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful operation",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "تم استرجاع سجل الطلبات بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 422, description: "Validation error - unknown status, invalid dates, to before from, or per_page outside 1 to 100")
        ]
    )]
    #[OA\Post(
        path: "/api/v1/orders",
        tags: ["Orders"],
        summary: "Place a new order / Checkout from active cart (Customer)",
        security: [["sanctum" => []]],
        responses: [
            new OA\Response(
                response: 201,
                description: "Order placed successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 201),
                        new OA\Property(property: "message", type: "string", example: "تم إنشاء الطلب بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(
                response: 422,
                description: "Unprocessable Entity - Empty cart, inactive product, or insufficient stock",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "status_code", type: "integer", example: 422),
                        new OA\Property(property: "message", type: "string", example: "لا يمكن إتمام الطلب، السلة فارغة.")
                    ]
                )
            )
        ]
    )]
    #[OA\Get(
        path: "/api/v1/orders/{order}",
        tags: ["Orders"],
        summary: "View single order details with ownership enforcement (Customer / Admin)",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "order", 
                in: "path", 
                required: true, 
                schema: new OA\Schema(type: "string", example: "01m4b5j7vbd037fr5z3ss9wv5p")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful operation",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "تم استرجاع تفاصيل الطلب بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Unauthorized access to another user's order"),
            new OA\Response(response: 404, description: "Order not found")
        ]
    )]
    #[OA\Patch(
        path: "/api/v1/orders/{order}/cancel",
        tags: ["Orders"],
        summary: "Cancel an order and restore inventory (Customer)",
        description: "Allowed while the order state machine permits cancelling, which is pending and confirmed. The ordered quantities are returned to stock and a stock movement is written for each item.",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "order", 
                in: "path", 
                required: true, 
                schema: new OA\Schema(type: "string", example: "01m4b5j7vbd037fr5z3ss9wv5p")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Order cancelled and stock restored successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "تم إلغاء الطلب واسترجاع المخزون بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Order not found"),
            new OA\Response(response: 422, description: "Unprocessable Entity - Order cannot be cancelled in current state")
        ]
    )]
    #[OA\Get(
        path: "/api/v1/admin/orders",
        tags: ["Admin - Orders"],
        summary: "List, search and filter all orders (Admin Only)",
        description: "Empty parameters are ignored.",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(name: "page", in: "query", required: false, description: "Page number", schema: new OA\Schema(type: "integer", example: 1, minimum: 1)),
            new OA\Parameter(name: "status", in: "query", required: false, description: "Only orders with this status", schema: new OA\Schema(type: "string", enum: ["pending", "confirmed", "processing", "shipped", "delivered", "cancelled"])),
            new OA\Parameter(name: "user_id", in: "query", required: false, description: "Only orders of this customer", schema: new OA\Schema(type: "string", format: "ulid", example: "01H4Z3ABC1234567890ABCDEFG")),
            new OA\Parameter(name: "search", in: "query", required: false, description: "Matches the order number, or the customer email, first name or last name, case-insensitive. Maximum 100 characters", schema: new OA\Schema(type: "string", example: "alice@", maxLength: 100)),
            new OA\Parameter(name: "from", in: "query", required: false, description: "First day to include, YYYY-MM-DD, from 00:00:00", schema: new OA\Schema(type: "string", format: "date", example: "2026-02-01")),
            new OA\Parameter(name: "to", in: "query", required: false, description: "Last day to include, YYYY-MM-DD, until 23:59:59. Must not be before from", schema: new OA\Schema(type: "string", format: "date", example: "2026-02-28")),
            new OA\Parameter(name: "sort", in: "query", required: false, description: "Sort column (default created_at)", schema: new OA\Schema(type: "string", enum: ["created_at", "total_amount"])),
            new OA\Parameter(name: "direction", in: "query", required: false, description: "Sort direction (default desc)", schema: new OA\Schema(type: "string", enum: ["asc", "desc"])),
            new OA\Parameter(name: "per_page", in: "query", required: false, description: "Items per page (default 15)", schema: new OA\Schema(type: "integer", example: 15, minimum: 1, maximum: 100))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful operation",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "تم استرجاع قائمة الطلبات بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 422, description: "Validation error - unknown status or customer, invalid dates, to before from, unknown sort column, or per_page outside 1 to 100")
        ]
    )]
    #[OA\Patch(
        path: "/api/v1/admin/orders/{order}/status",
        tags: ["Admin - Orders"],
        summary: "Update order status via state machine validation (Admin Only)",
        description: "Allowed moves: pending to confirmed or cancelled, confirmed to processing or cancelled, processing to shipped, shipped to delivered. Delivered and cancelled are final. Setting cancelled runs the same cancellation as the customer cancel route, so the stock is returned and stock movements are written.",
        security: [["sanctum" => []]],
        parameters: [
            new OA\Parameter(
                name: "order", 
                in: "path", 
                required: true, 
                schema: new OA\Schema(type: "string", example: "01m4b5j7vbd037fr5z3ss9wv5p")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["status"],
                properties: [
                    new OA\Property(
                        property: "status", 
                        type: "string", 
                        enum: ["pending", "confirmed", "processing", "shipped", "delivered", "cancelled"], 
                        example: "confirmed"
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Order status updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "تم تحديث حالة الطلب بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 404, description: "Order not found"),
            new OA\Response(
                response: 422, 
                description: "Unprocessable Entity - Invalid state transition or validation error",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "status_code", type: "integer", example: 422),
                        new OA\Property(property: "message", type: "string", example: "فشل في تحديث حالة الطلب.")
                    ]
                )
            )
        ]
    )]
    public function definitions()
    {
        // Placeholder method for structural attribute grouping
    }
}