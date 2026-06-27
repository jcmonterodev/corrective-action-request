<?php

namespace App\Providers;

use App\Helpers\UserNameHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Blade;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureProduction();

        Vite::useManifestFilename('.vite/manifest.json');

        $this->app->singleton('name', fn() => new UserNameHelper());

        Blade::directive('formatCategory', function ($expression) {
            return "<?php echo collect(explode('-', $expression))->map(fn(\$w) => ucfirst(\$w))->join(' '); ?>";
        });
        $url = config('app.url');
        URL::forceScheme(parse_url($url, PHP_URL_SCHEME));
        URL::forceRootUrl($url);
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn(): ?Password => app()->isProduction()
                ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
                : null
        );
    }

    protected function configureProduction(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        // Force HTTPS on all generated URLs (signed routes, email links, assets)
        URL::forceScheme('https');

        // Trust the reverse proxy (Nginx) so real IP and HTTPS are detected correctly
        Request::setTrustedProxies(
            ['127.0.0.1'],
            Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO,
        );

        // Strict Vite asset integrity (prevents CDN/asset tampering)
        #Vite::useCspNonce();
    }
}
