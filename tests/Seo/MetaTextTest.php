<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Seo;

use PHPUnit\Framework\TestCase;

/** Title length rule and test-type description (SEO review, step 2). */
final class MetaTextTest extends TestCase {
    public function testShortTitleKeepsTheContext(): void {
        $this->assertSame(
            'Geometry MCQs with Answers - Mathematics',
            title_with_context('Geometry MCQs with Answers', 'Mathematics', 60, 'Skoolyst MCQs')
        );
    }

    public function testLongTitleDropsTheContext(): void {
        $this->assertSame(
            'Companions & Khulafa-e-Rashideen MCQs with Answers',
            title_with_context('Companions & Khulafa-e-Rashideen MCQs with Answers', 'Islamic Studies', 60, 'Skoolyst MCQs')
        );
    }

    public function testEmptyContextReturnsTheMainPart(): void {
        $this->assertSame('Geometry MCQs', title_with_context('Geometry MCQs', '  ', 60, 'Skoolyst MCQs'));
    }

    public function testTitleExactlyAtTheLimitIsKept(): void {
        $main = str_repeat('a', 30);
        $context = str_repeat('b', 8); // 30 + 3 + 8 + 3 (" | ") + 16 = 60
        $this->assertSame($main . ' - ' . $context, title_with_context($main, $context, 60, str_repeat('s', 16)));
    }

    public function testTestTypeDescriptionHasNoZeroMockTests(): void {
        $view = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/views/pages/test-types/show.php');
        $this->assertStringContainsString('(int) $mockTestCount > 0', $view);
    }

    public function testPublicTitlesUseTheHelper(): void {
        $root = dirname(__DIR__, 2) . '/resources/views/pages';
        foreach (['topics/show.php', 'practice.php', 'test-types/subject-topic.php', 'test-types/show.php'] as $file) {
            $this->assertStringContainsString('title_with_context(', (string) file_get_contents("$root/$file"), $file);
        }
    }

    public function testSectionDirectiveLinesHaveNoParenthesesInTheValue(): void {
        // View.php compiles `@section('name', value)` with a lazy regex that stops at the FIRST ")":
        // a call like title_with_context(...) there breaks the page (error page on the live site).
        // Compute the value in the PHP block above and pass a plain variable.
        $dir = dirname(__DIR__, 2) . '/resources/views';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        $checked = 0;
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') continue;
            foreach (file($file->getPathname()) as $n => $line) {
                if (preg_match("/^\\s*@section\\('[^']+',\\s*(.+)\\)\\s*$/", $line, $m)) {
                    $checked++;
                    $this->assertStringNotContainsString(')', $m[1], $file->getPathname() . ':' . ($n + 1));
                }
            }
        }
        $this->assertGreaterThan(10, $checked);
    }
}
