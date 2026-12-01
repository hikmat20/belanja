<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.glass');

        // @rp($angka) -> "Rp 1.250.000"   |   @qty($angka) -> "2,5"
        Blade::directive('rp', fn ($e) => "<?php echo \\App\\Support\\Fmt::rp($e); ?>");
        Blade::directive('qty', fn ($e) => "<?php echo \\App\\Support\\Fmt::qty($e); ?>");
    }
}
