<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    public function __construct(\Illuminate\Contracts\Foundation\Application $app, \Illuminate\Routing\Router $router)
    {
        parent::__construct($app, $router);

        // Kunci tenant harus aktif sebelum model dari URL di-resolve, agar /admin/intern/{id}
        // milik kantor lain menghasilkan 404, bukan data kantor lain.
        $this->addToMiddlewarePriorityBefore(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\KunciTenantPusat::class
        );
        $this->addToMiddlewarePriorityBefore(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\TanpaPenyaringTenant::class
        );
    }

    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \App\Http\Middleware\SecurityHeaders::class, 
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\CatatAlfaOtomatis::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class.':api',
            \App\Http\Middleware\CatatAlfaOtomatis::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used instead of class names to conveniently assign middleware to routes and groups.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        'tanpa-penyaring-tenant' => \App\Http\Middleware\TanpaPenyaringTenant::class,
        'tenant-pusat' => \App\Http\Middleware\KunciTenantPusat::class,
        'intern' => \App\Http\Middleware\EnsureUserIsIntern::class,
        'mentor' => \App\Http\Middleware\EnsureUserIsMentor::class,
        'institusi' => \App\Http\Middleware\EnsureUserIsInstitusi::class,
        'industri' => \App\Http\Middleware\EnsureUserIsIndustri::class,
        'mitra.approved' => \App\Http\Middleware\EnsureMitraDisetujui::class,
        'public-chat' => \App\Http\Middleware\EnsurePublicChatAccess::class,
        'force-json' => \App\Http\Middleware\ForceJsonResponse::class,
        'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        'security' => \App\Http\Middleware\SecurityHeaders::class,
    ];
}
