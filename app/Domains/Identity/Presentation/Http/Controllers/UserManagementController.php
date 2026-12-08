<?php

namespace App\Domains\Identity\Presentation\Http\Controllers;

use App\Domains\Identity\Application\Actions\CreateUserByAdminAction;
use App\Domains\Identity\Presentation\Http\Requests\AdminCreateUserRequest;
use App\Domains\Identity\Presentation\Http\Resources\UserResource;
use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UserManagementController extends Controller
{
    use ApiResponse;

    public function store(AdminCreateUserRequest $request, CreateUserByAdminAction $action): JsonResponse
    {
        $user = $action->execute($request->user(), $request->validated());

        return $this->successResponse(
            new UserResource($user),
            'تم إنشاء المستخدم بنجاح',
            Response::HTTP_CREATED
        );
    }
}
