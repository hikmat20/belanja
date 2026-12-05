<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class AssetLinksController extends Controller
{
    /**
     * Digital Asset Links untuk aplikasi TWA (Bubblewrap).
     *
     * Tanpa berkas ini, aplikasi Android buatan Bubblewrap akan tampil dengan
     * address bar Chrome. Isi TWA_PACKAGE_NAME dan TWA_SHA256 di .env setelah
     * `bubblewrap build` menghasilkan sidik jari sertifikat penandatangan.
     */
    public function __invoke(): JsonResponse
    {
        $package = config('services.twa.package_name');
        $fingerprints = collect(explode(',', (string) config('services.twa.sha256')))
            ->map(fn (string $value): string => trim($value))
            ->filter()
            ->values()
            ->all();

        abort_if(blank($package) || $fingerprints === [], 404, 'Digital Asset Links belum disiapkan.');

        return response()->json([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => $package,
                'sha256_cert_fingerprints' => $fingerprints,
            ],
        ]]);
    }
}
