<?php

namespace App\Providers;

use App\Reading\FreeFirstReader;
use App\Reading\OpenRouterReader;
use App\Reading\ReceiptReader;
use App\Reading\TesseractReader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReceiptReader::class, function () {
            $key = (string) config('bahagibil.openrouter_key');

            return new FreeFirstReader(new TesseractReader, $key === '' ? null : new OpenRouterReader(config('bahagibil.model'), $key), config('bahagibil.reads_per_day'));
        });
    }

    public function boot(): void
    {
        // Without the host, pages also work behind a proxy that adds https.
        Vite::createAssetPathsUsing(fn (string $path) => "/$path");
        RateLimiter::for('new-bill', fn (Request $request) => Limit::perMinute(10)->by('new'.$request->ip()));
        // One table of friends often shares one address (the restaurant's wifi), so this is generous.
        RateLimiter::for('bill', fn (Request $request) => Limit::perMinute(1200)->by('bill'.$request->ip()));
    }
}
