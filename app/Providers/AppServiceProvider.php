<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach (array_keys(config('logging.channels',[])) as $channel) {
            $taps=config('logging.channels.'.$channel.'.tap',[]);
            config(['logging.channels.'.$channel.'.tap'=>[...$taps,\App\Logging\RedactSecrets::class]]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
