<?php

namespace App\Domains\Identity\Presentation\Http\Controllers;

use App\Domains\Identity\Application\Actions\DeleteUserAccountAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ApiResponse;
use App\Domains\Identity\Presentation\Http\Requests\RegisterRequest;
use App\Domains\Identity\Presentation\Http\Requests\LoginRequest;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Identity\Presentation\Http\Resources\UserResource;
use App\Domains\Identity\Application\Actions\RegisterUserAction;
use App\Domains\Identity\Application\Actions\LoginUserAction;
use App\Domains\Identity\Application\Actions\LogoutUserAction;
use App\Domains\Identity\Application\Actions\RefreshTokenAction;
use App\Domains\Identity\Application\Actions\UpdateUserPasswordAction;
use App\Domains\Identity\Application\Actions\UpdateUserProfileAction;
use App\Domains\Identity\Presentation\Http\Requests\UpdatePasswordRequest;
use App\Domains\Identity\Presentation\Http\Requests\UpdateProfileRequest;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Domains\Identity\Presentation\Http\Requests\ForgotPasswordRequest;
use App\Domains\Identity\Presentation\Http\Requests\ResetPasswordRequest;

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
        $action->execute($request);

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

    public function verifyEmail(string $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return $this->errorResponse('رابط التحقق غير صالح.', 422);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->successResponse(
                null,
                'البريد الإلكتروني مفعل مسبقاً'
            );
        }

        $user->markEmailAsVerified();

        event(new Verified($user));

        return $this->successResponse(
            null,
            'تم تفعيل البريد الإلكتروني بنجاح'
        );
    }

    public function sendVerificationEmail(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->errorResponse(
                'البريد الإلكتروني مفعل مسبقاً',
                Response::HTTP_BAD_REQUEST
            );
        }

        $request->user()->sendEmailVerificationNotification();

        return $this->successResponse(
            null,
            'تم إرسال رابط التفعيل إلى بريدك الإلكتروني'
        );
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        // Send the password reset link using Laravel's password broker
        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return $this->successResponse(
                null,
                'تم إرسال رابط استعادة كلمة المرور إلى بريدك الإلكتروني.'
            );
        }

        return $this->errorResponse(
            'فشل في إرسال رابط استعادة كلمة المرور.',
            Response::HTTP_BAD_REQUEST
        );
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));
                
                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->successResponse(
                null,
                'تم تغيير كلمة المرور بنجاح.'
            );
        }

        return $this->errorResponse(
            'رمز استعادة كلمة المرور غير صالح أو منتهي الصلاحية.',
            Response::HTTP_BAD_REQUEST
        );
    }
}