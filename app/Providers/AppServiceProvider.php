<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Règle unique de choix de mot de passe (#77) : 10 caractères, une lettre, un chiffre.
        Password::defaults(fn () => Password::min(10)->letters()->numbers());
        Paginator::defaultView('vendor.pagination.custom');
        Blade::directive('formatDate', function ($expression) {
            return "<?php echo Carbon\Carbon::parse($expression)->locale(app()->getLocale())->isoFormat('DD MMM YYYY HH:mm '); ?>";
        });
        Blade::directive('formatDateOnly', function ($expression) {
            return "<?php echo Carbon\Carbon::parse($expression)->locale(app()->getLocale())->isoFormat('DD MMM YYYY'); ?>";
        });
        Blade::directive('tempsEcoule', function ($expression) {
            return "<?php echo Carbon\Carbon::parse($expression)->locale(app()->getLocale())->diffForHumans([
                'parts' => true,
                'join' => true,
                'short' => true,
            ]); ?>";
        });
    }
}
