<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Domains\Identity\Infrastructure\Middleware\EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        /*
        |----------------------------------------------------------------------
        | API error handling: the ONE place where errors become HTTP responses
        |----------------------------------------------------------------------
        | Every error response has the same shape (see the `response()->error`
        | macro): { success: false, status_code, message, errors? }.
        |
        | Rules:
        |  - Controllers never catch exceptions. They just let them bubble up.
        |  - Expected business errors extend BusinessRuleException and carry
        |    their own message and status code (default 422).
        |  - Anything we did not expect becomes a generic 500. The real error
        |    is written to storage/logs/laravel.log and never sent to clients.
        |
        | Laravel tries these renderers in order and uses the first one that
        | returns a response, so the specific ones must come before the
        | generic ones at the bottom.
        */

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Expected business errors are not bugs, so keep them out of the error log.
        $exceptions->dontReport(BusinessRuleException::class);

        // Business rule errors (stock, empty cart, invalid status change, ...) -> usually 422
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->error($e->getMessage(), $e->statusCode());
            }
        });

        // 422 Invalid input (FormRequest validation)
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->error(
                    'فشل في التحقق من صحة البيانات المدخلة.',
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                    $e->errors()
                );
            }
        });

        // 401 Not logged in / invalid token
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->error('غير مصرح، يرجى تسجيل الدخول.', Response::HTTP_UNAUTHORIZED);
            }
        });

        // 404 Route or model not found
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->error('العنصر المطلوب غير موجود.', Response::HTTP_NOT_FOUND);
            }
        });

        // 405 Wrong HTTP method
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->error('طريقة الطلب غير مسموح بها لهذا المسار.', Response::HTTP_METHOD_NOT_ALLOWED);
            }
        });

        // 429 Too many requests (throttle)
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                $retryAfter = $e->getHeaders()['Retry-After'] ?? 60;

                return response()->error(
                    'لقد تجاوزت الحد المسموح من المحاولات. يرجى المحاولة مرة أخرى لاحقًا.',
                    Response::HTTP_TOO_MANY_REQUESTS,
                    ['retry_after_seconds' => (int) $retryAfter]
                );
            }
        });

        // 403 Forbidden (policy denied, unverified email, invalid signed URL)
        $exceptions->render(function (AuthorizationException|HttpException $e, Request $request) {
            if ($request->is('api/*')) {
                $status = $e instanceof HttpException ? $e->getStatusCode() : Response::HTTP_FORBIDDEN;

                if ($status === Response::HTTP_FORBIDDEN) {
                    return response()->error(
                        'ليس لديك صلاحية للقيام بهذا الإجراء أو أن الحساب غير مفعل.',
                        Response::HTTP_FORBIDDEN
                    );
                }
            }
        });

        // Any other HTTP error (e.g. 400, 419): keep its status code, hide its message
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('api/*')) {
                $status = $e->getStatusCode();

                return response()->error(
                    $status >= 500 ? 'حدث خطأ غير متوقع في الخادم.' : 'تعذر إتمام الطلب.',
                    $status
                );
            }
        });

        // 500 Everything unexpected: generic message only (details are in the log)
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->error(
                    'حدث خطأ غير متوقع في الخادم.',
                    Response::HTTP_INTERNAL_SERVER_ERROR
                );
            }
        });
    })->create();
