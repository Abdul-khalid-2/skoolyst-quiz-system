<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Helpers;

use PHPUnit\Framework\TestCase;

/** asset_min() runs with APP_DEBUG=false (set in tests/bootstrap.php), i.e. like production. */
final class AssetMinTest extends TestCase {
    private string $dirName;
    private string $dir;

    protected function setUp(): void {
        $this->dirName = 'assets/__phpunit_' . bin2hex(random_bytes(4));
        $this->dir = dirname(__DIR__, 2) . '/public/' . $this->dirName;
        mkdir($this->dir, 0775, true);
    }

    protected function tearDown(): void {
        foreach (glob($this->dir . '/*') ?: [] as $f) unlink($f);
        @rmdir($this->dir);
    }

    private function write(string $name, string $content): string {
        file_put_contents($this->dir . '/' . $name, $content);
        return $content;
    }

    public function testServesMinifiedFileWhenItWasBuiltFromTheCurrentSource(): void {
        $src = $this->write('a.css', 'body{color:red}');
        $this->write('a.min.css', '/*sk-src:' . sha1($src) . '*/body{color:red}');

        $url = asset_min($this->dirName . '/a.css');
        $this->assertStringContainsString('/a.min.css', $url);
    }

    public function testFallsBackToSourceWhenMinifiedFileIsStale(): void {
        $this->write('b.js', 'console.log(2)');
        $this->write('b.min.js', '/*sk-src:' . sha1('old source') . '*/console.log(1)');

        $url = asset_min($this->dirName . '/b.js');
        $this->assertStringContainsString('/b.js', $url);
        $this->assertStringNotContainsString('.min.', $url);
    }

    public function testFallsBackToSourceWhenThereIsNoMinifiedFile(): void {
        $this->write('c.css', 'p{margin:0}');
        $url = asset_min($this->dirName . '/c.css');
        $this->assertStringContainsString('/c.css', $url);
        $this->assertStringNotContainsString('.min.', $url);
    }

    public function testMinifiedFileWithoutTheHashHeaderIsNotTrusted(): void {
        $this->write('d.css', 'a{b:c}');
        $this->write('d.min.css', 'a{b:c}');
        $this->assertStringNotContainsString('.min.', asset_min($this->dirName . '/d.css'));
    }

    public function testOnlyCssAndJsAreSwitched(): void {
        $this->write('e.png', 'not really a png');
        $this->assertStringNotContainsString('.min.', asset_min($this->dirName . '/e.png'));
    }

    public function testUrlCarriesTheFileVersionForCacheBusting(): void {
        $this->write('f.css', 'x{y:z}');
        $this->assertMatchesRegularExpression('/f\.css\?v=\d+$/', asset_min($this->dirName . '/f.css'));
    }
}
