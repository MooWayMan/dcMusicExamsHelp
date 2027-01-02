<?php

namespace App\Http\Middleware;

use App\Models\PageMaintenance;
use App\Services\CommissionScheme;
use App\Services\Impersonation;
use App\Services\PiecePlans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Pages the browser draws by itself. Google only needs the public ones
     * ready-made, and these pick their sidebar by who is signed in, which the
     * server-side copy (resources/js/ssr.ts) does not know.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = [
        'admin',
        'admin/*',
        'dashboard',
        'dashboard/*',
        'settings',
        'settings/*',
    ];

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Surface impersonation state to the frontend so the sitewide banner
        // (resources/js/components/ImpersonationBanner.vue) can render and
        // offer the "Return to admin" button. Resolved lazily so we don't
        // touch the DB on every request when no impersonation is in flight.
        $impersonation = app(Impersonation::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'impersonating' => fn () => $impersonation->isImpersonating()
                    ? [
                        'admin_name' => $impersonation->originalAdmin()?->name,
                        'target_name' => $request->user()?->name,
                    ]
                    : null,
                // Whether this person gets the Piece tracker (sidebar link and
                // the dashboard card). The role list lives in PiecePlans.
                'pieceTracker' => fn () => $request->user() !== null
                    && app(PiecePlans::class)->canUse($request->user()),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // For the "earn commission" banner; null once the scheme's year is over.
            'commissionScheme' => fn () => app(CommissionScheme::class)->promo($request->user()),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'maintenancePages' => fn () => Schema::hasTable('page_maintenance')
                ? PageMaintenance::where('is_active', true)->pluck('message', 'page_slug')->toArray()
                : [],
        ];
    }
}
