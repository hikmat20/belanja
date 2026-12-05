<?php

namespace Tests\Feature;

use Tests\TestCase;

class AssetLinksTest extends TestCase
{
    public function test_asset_links_is_unavailable_until_twa_is_configured(): void
    {
        config(['services.twa.package_name' => null, 'services.twa.sha256' => null]);

        $this->get('/.well-known/assetlinks.json')->assertNotFound();
    }

    public function test_asset_links_lists_the_android_app_and_its_fingerprints(): void
    {
        config([
            'services.twa.package_name' => 'id.belanjakeluarga.app',
            'services.twa.sha256' => 'AA:BB , CC:DD',
        ]);

        $response = $this->get('/.well-known/assetlinks.json')->assertOk();
        $json = $response->json();

        $this->assertSame('delegate_permission/common.handle_all_urls', $json[0]['relation'][0]);
        $this->assertSame('android_app', $json[0]['target']['namespace']);
        $this->assertSame('id.belanjakeluarga.app', $json[0]['target']['package_name']);
        $this->assertSame(['AA:BB', 'CC:DD'], $json[0]['target']['sha256_cert_fingerprints']);
    }
}
