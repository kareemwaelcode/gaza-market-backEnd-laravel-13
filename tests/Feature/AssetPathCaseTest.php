<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AssetPathCaseTest extends TestCase
{
    public function test_views_do_not_use_lowercase_gazamarket_asset_paths(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (str_contains($file->getContents(), "asset('gazamarket/")) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_every_gazamarket_asset_referenced_in_views_exists_with_exact_case(): void
    {
        $missing = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all("/asset\('(gazaMarket\/[^']+)'\)/", $file->getContents(), $matches);

            foreach ($matches[1] as $path) {
                if (! File::exists(public_path($path))) {
                    $missing[] = $file->getRelativePathname().' => '.$path;
                }
            }
        }

        $this->assertSame([], $missing);
    }
}