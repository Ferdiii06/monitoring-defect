<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DefectJsonParserService;
use App\Services\OfflineMasterDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfflineFormDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function glSession(string $name = 'GL_OFFLINE'): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'User',
            'user_name'     => $name,
            'current_shift' => '1A',
        ];
    }

    public function test_guest_rejected_and_gl_can_download_with_proper_headers(): void
    {
        $this->get(route('operator.offline_form.download'))
            ->assertRedirect(route('login'));

        $response = $this->withSession($this->glSession())
            ->get(route('operator.offline_form.download'));

        $response->assertOk();
        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('idrect-form-offline_' . now()->format('Y-m-d') . '.html', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_offline_html_is_self_contained_under_250kb_and_has_no_tokens_or_external_urls(): void
    {
        $response = $this->withSession($this->glSession())
            ->get(route('operator.offline_form.download'));

        $html = $response->getContent();
        $sizeKb = strlen($html) / 1024;

        $this->assertLessThan(250, $sizeKb, "Offline HTML size ({$sizeKb} KB) exceeded 250 KB");
        $this->assertStringNotContainsString('_token', $html);
        $this->assertDoesNotMatchRegularExpression('/<(script|link|img)[^>]+(src|href)=["\']https?:\/\//i', $html);
        $this->assertStringNotContainsString('fetch(', $html);
        $this->assertStringContainsString('Cara pakai', $html);
        $this->assertStringContainsString('Simpan Hasil Isian', $html);
        $this->assertStringNotContainsString('Export JSON', $html);
        $this->assertStringContainsString('Tersimpan di folder Download pada HP/HT', $html);
        $this->assertStringContainsString('Buka aplikasi IDRECT lalu menu Upload Form Offline, kemudian pilih berkas ini dari folder Download.', $html);
        $this->assertStringContainsString('Mengerti', $html);
    }

    public function test_embedded_json_contains_snapshot_version_and_safely_escapes_script_injection_in_gl_name(): void
    {
        $maliciousName = 'GL </script><script>alert("xss")</script> "test"';
        $response = $this->withSession($this->glSession($maliciousName))
            ->get(route('operator.offline_form.download'));

        $html = $response->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html);

        preg_match('/<script id="offline-master-data" type="application\/json">(.*?)<\/script>/s', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $decoded = json_decode($matches[1], true);
        $this->assertIsArray($decoded);
        $this->assertSame(1, $decoded['schema_version']);
        $this->assertSame($maliciousName, $decoded['gl_user_name']);
        $this->assertSame(['1A', '1B', '2A', '2B'], $decoded['valid_shifts']);
        $this->assertSame('1A', $decoded['default_shift']);
        $this->assertSame(app(OfflineMasterDataService::class)->version(), $decoded['master_data_version']);
        $this->assertArrayHasKey('snapshot', $decoded);
        $this->assertArrayHasKey('conveyorMap', $decoded['snapshot']);
        $this->assertArrayHasKey('preAssyCarlines', $decoded['snapshot']);
        $this->assertArrayHasKey('finalAssyDefects', $decoded['snapshot']);
        $this->assertArrayHasKey('preAssyDefects', $decoded['snapshot']);
    }

    public function test_exported_json_contract_is_accepted_by_defect_json_parser_service(): void
    {
        $user = User::factory()->create(['name' => 'GL_CONTRACT']);
        $master = app(OfflineMasterDataService::class);

        $exported = [
            'meta' => [
                'schema_version'      => 1,
                'generated_at'        => now()->toIso8601String(),
                'master_data_version' => $master->version(),
                'gl_user_name'        => $user->name,
                'shift'               => '1A',
            ],
            'entries' => [
                [
                    'client_uuid'  => Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '08:00',
                    'shift'        => '1A',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'CONV-1',
                    'jenis_defect' => 'Zero Defect',
                    'sub_defect'   => '-',
                    'jumlah'       => 0,
                ],
            ],
        ];

        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'offline_contract_' . Str::uuid() . '.json';
        file_put_contents($tmp, json_encode($exported));

        $result = app(DefectJsonParserService::class)->parse($tmp);
        @unlink($tmp);

        $this->assertEmpty($result['errors']);
        $this->assertCount(1, $result['rows']);
    }
}
