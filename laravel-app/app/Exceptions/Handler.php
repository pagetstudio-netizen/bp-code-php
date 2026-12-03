<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function render($request, Throwable $e)
    {
        if ($e instanceof TokenMismatchException && $request instanceof Request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'SESSION_EXPIRED',
                    'message' => 'Votre formulaire a expiré. Actualisez la page et vérifiez votre historique avant de réessayer.',
                    'retry' => false,
                ], 419)->header('Cache-Control', 'no-store, private');
            }

            if ($request->routeIs('logout')) {
                return redirect()
                    ->route('logout.confirm', [], 303)
                    ->with('error', 'Votre formulaire de déconnexion a expiré. Confirmez à nouveau la déconnexion.');
            }

            if ($request->routeIs('login.submit', 'register.submit', 'admin.login-submit')) {
                $loginRoute = $request->routeIs('admin.login-submit')
                    ? 'admin.login'
                    : ($request->routeIs('register.submit') ? 'register' : 'login');

                return redirect()
                    ->route($loginRoute, [], 303)
                    ->withInput($request->only('phone', 'phone_code', 'ref_by'))
                    ->with('error', 'Votre session a expiré. Veuillez réessayer.');
            }

            $adminPrefix = trim((string) config('admin.route', 'admin'), '/');
            $isAdmin = $request->is($adminPrefix, $adminPrefix . '/*');
            $guard = $isAdmin ? 'admin' : 'web';
            $fallback = $isAdmin ? 'admin.login' : 'login';

            if (Auth::guard($guard)->check()) {
                $fallback = $isAdmin ? 'admin.console.dashboard' : 'dashboard';
                $previous = parse_url((string) $request->headers->get('referer', ''));

                // Recover only to a same-origin page that accepts GET. Never
                // replay the failed POST/PUT/DELETE, especially money operations.
                if (is_array($previous)
                    && ($previous['host'] ?? '') === $request->getHost()
                    && ($previous['scheme'] ?? '') === $request->getScheme()
                    && ($previous['port'] ?? $request->getPort()) === $request->getPort()
                    && str_starts_with($previous['path'] ?? '', '/')
                ) {
                    $target = $request->getSchemeAndHttpHost() . $previous['path'];
                    try {
                        Route::getRoutes()->match(Request::create($target, 'GET'));

                        return redirect()->to($target, 303)
                            ->with('error', 'Votre formulaire a expiré. Vérifiez les informations et votre historique avant de réessayer.');
                    } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException |
                        \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $ignored) {
                        // Fall back to a known safe page instead of another error.
                    }
                }
            }

            return redirect()->route($fallback, [], 303)
                ->with('error', 'Votre formulaire a expiré. Vérifiez les informations et votre historique avant de réessayer.');
        }

        return parent::render($request, $e);
    }

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
