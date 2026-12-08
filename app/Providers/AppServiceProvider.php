<?php

namespace App\Providers;

use App\Models\Location;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        if (app()->environment('production') && ! app()->runningInConsole()) {
            $flagPath = storage_path('app/.db_bootstrapped');
            if (! file_exists($flagPath)) {
                try {
                    if (! Schema::hasTable('users')) {
                        Artisan::call('migrate', ['--force' => true]);
                        Artisan::call('db:seed', ['--force' => true]);
                    }
                    @file_put_contents($flagPath, now()->toIso8601String());
                } catch (Throwable $e) {
                    report($e);
                }
            }

            $portsFlagPath = storage_path('app/.ports_bootstrapped');
            if (! file_exists($portsFlagPath)) {
                try {
                    if (Schema::hasTable('locations') && Location::query()->count() < 100) {
                        Artisan::call('db:seed', ['--class' => 'WorldPortSeeder', '--force' => true]);
                    }
                    @file_put_contents($portsFlagPath, now()->toIso8601String());
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
    }
}
