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
}
