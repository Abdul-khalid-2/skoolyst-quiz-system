<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Seo;

use PHPUnit\Framework\TestCase;

/** Item 3 (WebMCP): one read-only search tool. Item 4 (MCP Server Card): deliberately NOT published (no MCP server exists). */
final class WebMcpTest extends TestCase {
    private string $root;
    private string $script;

    protected function setUp(): void {
        $this->root = dirname(__DIR__, 2);
        $this->script = (string) file_get_contents($this->root . '/resources/views/components/webmcp.php');
    }

    public function testToolIsReadOnlySearchAndFeatureDetected(): void {
        $this->assertStringContainsString("name: 'search_mcqs'", $this->script);
        $this->assertStringContainsString('readOnlyHint: true', $this->script);
        $this->assertStringContainsString("typeof mc.registerTool !== 'function'", $this->script);
        $this->assertStringContainsString('<?= csp_nonce() ?>', $this->script);
        $this->assertStringContainsString("route('search.api')", $this->script);
    }

    public function testNoWritesNoStorageNoExternalCalls(): void {
        foreach (['POST', 'PUT', 'DELETE', 'localStorage', 'sessionStorage', 'document.cookie', 'http://', 'https://'] as $bad) {
            $this->assertStringNotContainsString($bad, $this->script, $bad);
        }
    }

    public function testLayoutIncludesTheComponent(): void {
        $layout = (string) file_get_contents($this->root . '/resources/views/layouts/app.php');
        $this->assertStringContainsString("@include('components.webmcp')", $layout);
    }

    public function testNoFakeMcpServerCardIsPublished(): void {
        $this->assertSame(false, is_file($this->root . '/public/.well-known/mcp/server-card.json'));
        $this->assertSame(false, is_dir($this->root . '/public/.well-known/mcp'));
        $routes = (string) file_get_contents($this->root . '/routes/web.php');
        $this->assertStringNotContainsString('server-card', $routes);
    }
}
