<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use SocialiteProviders\Apple\Provider as AppleProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureSocialite();
        $this->useBuiltAssetsOnTunnel();
    }

    /**
     * Serve the built files to anyone coming through a Cloudflare tunnel.
     *
     * While `composer run dev` is running, pages load their scripts from the
     * dev server on this machine, which a visitor elsewhere cannot reach.
     */
    protected function useBuiltAssetsOnTunnel(): void
    {
        if (str_ends_with((string) request()->getHost(), '.trycloudflare.com')) {
            Vite::useHotFile(storage_path('framework/vite-tunnel.hot'));
        }
    }

    /**
     * Teach Socialite about the providers it does not ship with.
     */
    protected function configureSocialite(): void
    {
        Event::listen(fn (SocialiteWasCalled $event) => $event->extendSocialite(
            'apple',
            AppleProvider::class,
        ));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
