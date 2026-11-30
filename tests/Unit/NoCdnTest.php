<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Strict no-CDN rule: views must not load scripts, styles, fonts or images from
 * external URLs. Put libraries in public/vendor/ and use asset('vendor/...').
 */
class NoCdnTest extends TestCase
{
    public function test_views_do_not_reference_external_assets(): void
    {
        $views = dirname(__DIR__, 2).'/resources/views';
        $offending = [];

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }
            foreach (file($file->getPathname()) as $i => $line) {
                // src="https://..." / href="//..." / url(https://...) / @import "https://..."
                if (preg_match('~(?:\b(?:src|href)\s*=\s*["\']|url\(\s*["\']?|@import\s+["\'])(?:https?:)?//~i', $line)) {
                    $offending[] = substr($file->getPathname(), strlen($views) + 1).':'.($i + 1).'  '.trim($line);
                }
            }
        }

        $this->assertSame([], $offending, "External (CDN) assets are not allowed. Host them in public/vendor/:\n".implode("\n", $offending));
    }
}
