<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** หน้าเว็บต้องใช้งานได้โดยไม่ต้องออกอินเทอร์เน็ต: ไลบรารี/ฟอนต์อยู่ใน public/vendor เท่านั้น */
class LocalAssetsTest extends TestCase
{
    public function test_views_do_not_load_assets_from_external_sites(): void
    {
        $external = '#(<script[^>]+src|<link[^>]+href)\s*=\s*["\'](https?:)?//|@import\s+(url\()?\s*["\']?(https?:)?//|url\(\s*["\']?(https?:)?//#i';
        $found = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (preg_match($external, $file->getContents())) {
                $found[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $found, 'พบการโหลดไฟล์จากเว็บภายนอก');
    }

    public function test_every_vendor_asset_referenced_by_views_exists(): void
    {
        $missing = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all("#asset\('(vendor/[^']+)'\)#", $file->getContents(), $matches);
            foreach ($matches[1] as $path) {
                if (!is_file(public_path($path))) {
                    $missing[] = "{$path} ({$file->getRelativePathname()})";
                }
            }
        }

        foreach (File::glob(public_path('vendor/fonts/*.css')) as $css) {
            preg_match_all('#url\(([^)]+)\)#', File::get($css), $matches);
            foreach ($matches[1] as $path) {
                if (!is_file(dirname($css) . '/' . $path)) {
                    $missing[] = $path;
                }
            }
        }

        $this->assertSame([], $missing);
    }
}
