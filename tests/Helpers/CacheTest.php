<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Helpers;

use PHPUnit\Framework\TestCase;

final class CacheTest extends TestCase {
    /** @var string[] */
    private array $keys = [];

    protected function setUp(): void {
        $_ENV['CACHE_ENABLED'] = 'true';
    }

    protected function tearDown(): void {
        foreach ($this->keys as $key) {
            @unlink($this->fileFor($key));
        }
        $_ENV['CACHE_ENABLED'] = 'true';
    }

    private function key(): string {
        return $this->keys[] = 'phpunit-' . bin2hex(random_bytes(6));
    }

    private function fileFor(string $key): string {
        return cache_dir() . '/' . hash('sha256', $key) . '.json';
    }

    public function testComputesOnceThenServesFromCache(): void {
        $key = $this->key();
        $calls = 0;
        $compute = function () use (&$calls) { $calls++; return ['n' => 42]; };

        $this->assertSame(['n' => 42], cache_remember($key, 60, $compute));
        $this->assertSame(['n' => 42], cache_remember($key, 60, $compute));
        $this->assertSame(1, $calls);
    }

    public function testZeroTtlNeverCaches(): void {
        $key = $this->key();
        $calls = 0;
        $compute = function () use (&$calls) { return ++$calls; };

        cache_remember($key, 0, $compute);
        cache_remember($key, 0, $compute);
        $this->assertSame(2, $calls);
        $this->assertFileDoesNotExist($this->fileFor($key));
    }

    public function testDisabledCacheAlwaysComputes(): void {
        $_ENV['CACHE_ENABLED'] = 'false';
        $key = $this->key();
        $calls = 0;
        $compute = function () use (&$calls) { return ++$calls; };

        cache_remember($key, 60, $compute);
        cache_remember($key, 60, $compute);
        $this->assertSame(2, $calls);
    }

    public function testExpiredEntryIsRecomputed(): void {
        $key = $this->key();
        $calls = 0;
        $compute = function () use (&$calls) { return ++$calls; };

        cache_remember($key, 10, $compute);
        touch($this->fileFor($key), time() - 100);   // make it 100 s old
        $this->assertSame(2, cache_remember($key, 10, $compute));
    }

    public function testCorruptCacheFileIsIgnored(): void {
        $key = $this->key();
        cache_remember($key, 60, fn () => 'first');
        file_put_contents($this->fileFor($key), '{not json');

        $this->assertSame('second', cache_remember($key, 60, fn () => 'second'));
    }

    public function testNullAndFalsyValuesAreCachedToo(): void {
        $key = $this->key();
        $calls = 0;
        $compute = function () use (&$calls) { $calls++; return null; };

        cache_remember($key, 60, $compute);
        $this->assertNull(cache_remember($key, 60, $compute));
        $this->assertSame(1, $calls);
    }

    public function testNullIsNeverStoredWhenCacheNullIsFalse(): void {
        // Used for "slug not found": random URLs probed by bots must not fill the cache folder.
        $key = $this->key();
        $calls = 0;
        $compute = function () use (&$calls) { $calls++; return null; };

        $this->assertNull(cache_remember($key, 60, $compute, false));
        $this->assertNull(cache_remember($key, 60, $compute, false));
        $this->assertSame(2, $calls);
        $this->assertFileDoesNotExist($this->fileFor($key));
    }

    public function testFoundValueIsStillCachedWhenCacheNullIsFalse(): void {
        $key = $this->key();
        $calls = 0;
        $compute = function () use (&$calls) { $calls++; return ['topic' => 'magnetism']; };

        cache_remember($key, 60, $compute, false);
        $this->assertSame(['topic' => 'magnetism'], cache_remember($key, 60, $compute, false));
        $this->assertSame(1, $calls);
    }

    public function testUnicodeSurvivesTheRoundTrip(): void {
        $key = $this->key();
        cache_remember($key, 60, fn () => ['title' => 'اردو گرامر']);
        $this->assertSame(['title' => 'اردو گرامر'], cache_remember($key, 60, fn () => []));
    }

    public function testEnabledFollowsEnvOverride(): void {
        $_ENV['CACHE_ENABLED'] = 'false';
        $this->assertFalse(cache_enabled());
        $_ENV['CACHE_ENABLED'] = 'true';
        $this->assertTrue(cache_enabled());
    }
}
