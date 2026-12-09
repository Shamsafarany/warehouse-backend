<?php

namespace App\Domains\Identity\Presentation\Http\Controllers;

use App\Domains\Identity\Application\Actions\DeleteUserAccountAction;
use App\Domains\Identity\Application\Actions\LoginUserAction;
use App\Domains\Identity\Application\Actions\LogoutUserAction;
use App\Domains\Identity\Application\Actions\RefreshTokenAction;
use App\Domains\Identity\Application\Actions\RegisterUserAction;
use App\Domains\Identity\Application\Actions\ResetUserPasswordAction;
use App\Domains\Identity\Application\Actions\SendEmailVerificationAction;
use App\Domains\Identity\Application\Actions\SendPasswordResetLinkAction;
use App\Domains\Identity\Application\Actions\UpdateUserPasswordAction;
use App\Domains\Identity\Application\Actions\UpdateUserProfileAction;
use App\Domains\Identity\Application\Actions\VerifyUserEmailAction;
use App\Domains\Identity\Presentation\Http\Requests\ForgotPasswordRequest;
use App\Domains\Identity\Presentation\Http\Requests\LoginRequest;
use App\Domains\Identity\Presentation\Http\Requests\RegisterRequest;
use App\Domains\Identity\Presentation\Http\Requests\ResetPasswordRequest;
use App\Domains\Identity\Presentation\Http\Requests\UpdatePasswordRequest;
use App\Domains\Identity\Presentation\Http\Requests\UpdateProfileRequest;
use App\Domains\Identity\Presentation\Http\Resources\UserResource;
use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest $request, RegisterUserAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        return $this->successResponse(
            [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
            ],
            'تم إنشاء الحساب بنجاح',
            Response::HTTP_CREATED
        );
    }

    public function login(LoginRequest $request, LoginUserAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        return $this->successResponse(
            [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
            ],
            'تم تسجيل الدخول بنجاح'
        );
    }

    public function logout(Request $request, LogoutUserAction $action): JsonResponse
    {
        $action->execute($request->user());

        return $this->successResponse(
            null,
            'تم تسجيل الخروج بنجاح'
        );
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            new UserResource($request->user()),
            'تم استرجاع بيانات الحساب بنجاح'
        );
    }

    public function updateProfile(UpdateProfileRequest $request, UpdateUserProfileAction $action): JsonResponse
    {
        $user = $action->execute($request->user(), $request->validated());

        return $this->successResponse(
            new UserResource($user),
            'تم تحديث البيانات الشخصية بنجاح'
        );
    }

    public function updatePassword(UpdatePasswordRequest $request, UpdateUserPasswordAction $action): JsonResponse
    {
        $action->execute($request->user(), $request->password);

        return $this->successResponse(
            null,
            'تم تغيير كلمة المرور بنجاح'
        );
    }

    public function destroy(Request $request, DeleteUserAccountAction $action): JsonResponse
    {
        $action->execute($request->user());

        return $this->successResponse(
            null,
            'تم حذف الحساب بنجاح'
        );
    }

    public function refresh(Request $request, RefreshTokenAction $action): JsonResponse
    {
        $newToken = $action->execute($request->user());

        return $this->successResponse(
            [
                'token' => $newToken,
            ],
            'تم تجديد الرمز بنجاح'
        );
    }

    public function verifyEmail(string $id, string $hash, VerifyUserEmailAction $action): JsonResponse
    {
        $newlyVerified = $action->execute($id, $hash);

        return $this->successResponse(
            null,
            $newlyVerified ? 'تم تفعيل البريد الإلكتروني بنجاح' : 'البريد الإلكتروني مفعل مسبقاً'
        );
    }

    public function sendVerificationEmail(Request $request, SendEmailVerificationAction $action): JsonResponse
    {
        $action->execute($request->user());

        return $this->successResponse(
            null,
            'تم إرسال رابط التفعيل إلى بريدك الإلكتروني'
        );
    }

    public function forgotPassword(ForgotPasswordRequest $request, SendPasswordResetLinkAction $action): JsonResponse
    {
        $action->execute($request->validated('email'));

        return $this->successResponse(
            null,
            'إذا كان البريد الإلكتروني مسجلاً لدينا، فقد تم إرسال رابط استعادة كلمة المرور إليه.'
        );
    }

    public function redirectToResetPasswordPage(Request $request, string $token): RedirectResponse
    {
        $query = http_build_query([
            'token' => $token,
            'email' => $request->query('email'),
        ]);

        return redirect()->away(
            rtrim(config('app.frontend_url'), '/') . '/reset-password?' . $query
        );
    }

    public function resetPassword(ResetPasswordRequest $request, ResetUserPasswordAction $action): JsonResponse
    {
        $action->execute($request->validated());

        return $this->successResponse(
            null,
            'تم تغيير كلمة المرور بنجاح.'
        );
    }
}
