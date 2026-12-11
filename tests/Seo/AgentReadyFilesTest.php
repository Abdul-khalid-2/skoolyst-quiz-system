<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Seo;

use PHPUnit\Framework\TestCase;

/** Static checks for robots.txt, llms.txt and the SEO contact config (item 5, 8, 2 of the agent-ready task). */
final class AgentReadyFilesTest extends TestCase {
    private string $root;

    protected function setUp(): void {
        $this->root = dirname(__DIR__, 2);
    }

    public function testRobotsHasContentSignalInsideTheStarGroup(): void {
        $robots = (string) file_get_contents($this->root . '/public/robots.txt');
        $this->assertMatchesRegularExpression(
            '/User-agent: \*\R(?:[^\r\n]+\R)*?Content-Signal: search=yes, ai-input=yes, ai-train=no\R/',
            $robots
        );
        $this->assertStringContainsString('Sitemap: https://mcqs.skoolyst.com/sitemap.xml', $robots);
    }

    public function testEveryFixedLlmsUrlIsARealRoute(): void {
        $llms = (string) file_get_contents($this->root . '/public/llms.txt');
        $routes = (string) file_get_contents($this->root . '/routes/web.php');

        preg_match_all('#\]\(https://mcqs\.skoolyst\.com(/[^)\s]*)\)#', $llms, $m);
        $this->assertNotEmpty($m[1]);

        foreach (array_unique($m[1]) as $path) {
            $this->assertStringContainsString("'" . $path . "'", $routes, "llms.txt links to $path but no such route");
        }
    }

    public function testContactConfigIsFilledAndNotAPlaceholder(): void {
        $seo = require $this->root . '/config/seo.php';
        $this->assertSame('skoolyst@gmail.com', $seo['contact_email']);
        $this->assertMatchesRegularExpression('/^\+\d{10,15}$/', $seo['contact_phone']);
        $this->assertNotEmpty($seo['contact_phone_display']);
        $this->assertCount(3, $seo['same_as']);
        foreach ($seo['same_as'] as $url) {
            $this->assertStringStartsWith('https://', $url);
        }
    }
}
