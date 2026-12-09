<?php

namespace App\Domains\Identity\Presentation\Docs;

use OpenApi\Attributes as OA;

#[OA\Tag(
    name: "Admin - Users",
    description: "Admin-only user management"
)]
class UserManagementOpenApi
{
    #[OA\Post(
        path: "/api/v1/admin/users",
        tags: ["Admin - Users"],
        summary: "Create a user with a chosen role (Admin Only)",
        security: [["sanctum" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["first_name", "last_name", "email", "password", "password_confirmation", "role"],
                properties: [
                    new OA\Property(property: "first_name", type: "string", example: "Sham"),
                    new OA\Property(property: "last_name", type: "string", example: "Al Safarany"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "new.admin@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "password123"),
                    new OA\Property(property: "password_confirmation", type: "string", format: "password", example: "password123"),
                    new OA\Property(property: "role", type: "string", enum: ["admin", "customer"], example: "admin")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "User created. A verification email is sent to the new user",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "status_code", type: "integer", example: 201),
                        new OA\Property(property: "message", type: "string", example: "تم إنشاء المستخدم بنجاح")
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden - Admin access required"),
            new OA\Response(response: 422, description: "Validation error")
        ]
    )]
    public function store(): void
    {
    }
}
