<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Seo;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Link header (item 7) and Markdown on request (item 6): pure helpers in app/Helpers/discovery.php. */
final class AgentDiscoveryTest extends TestCase {
    private string $root;

    protected function setUp(): void {
        $this->root = dirname(__DIR__, 2);
    }

    public static function acceptCases(): array {
        return [
            'only markdown'              => ['text/markdown', true],
            'markdown first, html lower' => ['text/markdown, text/html;q=0.9', true],
            'markdown with charset'      => ['text/markdown; charset=utf-8', true],
            'browser'                    => ['text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,*/*;q=0.8', false],
            'any type'                   => ['*/*', false],
            'equal q goes to html'       => ['text/html, text/markdown', false],
            'markdown lower than html'   => ['text/markdown;q=0.5, text/html;q=0.9', false],
            'markdown refused'           => ['text/markdown;q=0', false],
            'markdown vs wildcard only'  => ['text/markdown, */*;q=0.1', true],
            'empty header'               => ['', false],
        ];
    }

    #[DataProvider('acceptCases')]
    public function testAcceptNegotiation(string $accept, bool $expected): void {
        $this->assertSame($expected, request_accepts_markdown($accept), $accept);
    }

    public function testHomepageLinkHeaderPointsToLlmsTxtAndMarkdown(): void {
        $h = discovery_link_header('/', 'https://mcqs.example');
        $this->assertStringContainsString('<https://mcqs.example/llms.txt>; rel="describedby"; type="text/plain"', $h);
        $this->assertStringContainsString('<https://mcqs.example/>; rel="alternate"; type="text/markdown"', $h);
    }

    public function testOtherPublicPagesGetOnlyTheLlmsTxtLink(): void {
        $h = discovery_link_header('/about', 'https://mcqs.example');
        $this->assertStringContainsString('llms.txt', $h);
        $this->assertStringNotContainsString('text/markdown', $h);
    }

    #[DataProvider('privatePaths')]
    public function testPrivatePathsGetNoLinkHeader(string $path): void {
        $this->assertSame('', discovery_link_header($path, 'https://mcqs.example'), $path);
    }

    public static function privatePaths(): array {
        return [['/dashboard'], ['/dashboard/mcqs'], ['/login'], ['/register'], ['/search'], ['/ads/click/1'],
                ['/mock-tests/abc/take'], ['/mock-tests/abc/result'], ['/topics/abc/result'], ['/api/search']];
    }

    private function sampleData(): array {
        return [
            'popularSubjects' => [['name' => 'Biology', 'slug' => 'biology']],
            'stats' => ['mcqs' => 120, 'subjects' => 4, 'topics' => 30, 'testTypes' => 3],
            'testTypes' => [['name' => 'MDCAT', 'slug' => 'mdcat', 'description' => 'Medical *entry* test', 'subject_count' => 4, 'mcq_count' => 90]],
            'subjects' => [['name' => 'Bio [1] <b>x</b>', 'slug' => 'biology', 'description' => '<script>alert(1)</script>Cells & more', 'topic_count' => 5, 'mcq_count' => 40]],
        ];
    }

    private function sampleUrls(): array {
        return [
            'test_types' => 'https://m.test/test-types', 'mock_tests' => 'https://m.test/mock-tests', 'subjects' => 'https://m.test/subjects',
            'search' => 'https://m.test/search', 'about' => 'https://m.test/about', 'contact' => 'https://m.test/contact',
            'privacy' => 'https://m.test/privacy-policy', 'terms' => 'https://m.test/terms',
            'subject' => fn(string $s) => 'https://m.test/subjects/' . $s,
            'test_type' => fn(string $s) => 'https://m.test/test-types/' . $s,
        ];
    }

    public function testHomeMarkdownHasTheHomepageContentAndLinks(): void {
        $md = home_markdown($this->sampleData(), $this->sampleUrls(), 'a@b.test', '+920000000', '0000 000');

        $this->assertStringStartsWith('# Master Your Exams with Skoolyst MCQs', $md);
        $this->assertStringContainsString('- Total MCQs: 120', $md);
        $this->assertStringContainsString('(https://m.test/test-types/mdcat)', $md);
        $this->assertStringContainsString('(https://m.test/subjects/biology)', $md);
        $this->assertStringContainsString('(5 Topics, 40 MCQs)', $md);
        $this->assertStringContainsString('(4 Topics, 90 MCQs)', $md);
        $this->assertStringContainsString('[Contact](https://m.test/contact)', $md);
        $this->assertStringContainsString('(mailto:a@b.test)', $md);
        $this->assertStringContainsString('(tel:+920000000)', $md);
    }

    public function testHomeMarkdownEscapesMarkupAndDropsHtml(): void {
        $md = home_markdown($this->sampleData(), $this->sampleUrls());

        $this->assertStringNotContainsString('<script', $md);
        $this->assertStringNotContainsString('<b>', $md);
        $this->assertStringContainsString('Medical \*entry\* test', $md);
        $this->assertStringContainsString('Bio \[1\] x', $md);
        $this->assertStringNotContainsString('Sponsored', $md);
    }

    public function testWiring(): void {
        $index = (string) file_get_contents($this->root . '/public/index.php');
        $this->assertStringContainsString('send_discovery_headers(', $index);

        $page = (string) file_get_contents($this->root . '/app/Controllers/PageController.php');
        $this->assertStringContainsString("header('Vary: Accept')", $page);
        $this->assertStringContainsString('request_accepts_markdown(', $page);
    }
}
