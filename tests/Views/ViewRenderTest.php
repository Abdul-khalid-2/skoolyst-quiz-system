<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Views;

use PHPUnit\Framework\TestCase;
use Skoolyst\Core\Router;
use Skoolyst\Core\View;

/**
 * Renders the real public views with fake data (plain arrays, no MySQL, no web server).
 *
 * Why: on 2026-12-12 a view line that the template compiler (View.php) cannot handle gave a live
 * HTTP 500 and no test noticed, because the tests only read the file text. Here the template is
 * compiled and executed, so a compile or runtime error in a view fails the test BEFORE deploy.
 * (A broken compile shows up as a ParseError/Error from the include, which fails the test.)
 */
final class ViewRenderTest extends TestCase {
    private const NASTY = 'Is 5 < 6 & "ok"? </script><b id="x">boom</b>';

    /** @var array<string, mixed> */
    private array $serverBackup = [];

    protected function setUp(): void {
        parent::setUp();
        $this->serverBackup = $_SERVER;

        // Named routes (route('topics.show', ...)) are registered by routes/web.php: load them once.
        if (!self::routesLoaded()) {
            $router = new Router();
            require dirname(__DIR__, 2) . '/routes/web.php';
        }

        $_SERVER['REQUEST_URI'] = '/test-page';
        $_SERVER['HTTP_HOST'] = 'mcqs.test';
        $_SESSION = []; // not logged in
    }

    protected function tearDown(): void {
        $_SERVER = $this->serverBackup;
        $_SESSION = [];
        parent::tearDown();
    }

    private static function routesLoaded(): bool {
        try {
            Router::urlFor('practice.submit'); // a name only routes/web.php defines
            return true;
        } catch (\RuntimeException) {
            return false;
        }
    }

    // ---- fake data (same column names as the real queries return) ----

    /** @return array<string, mixed> */
    private function subject(array $over = []): array {
        return $over + [
            'id' => 1, 'name' => 'Islamic Studies', 'slug' => 'islamic-studies',
            'description' => 'Islamic Studies MCQs for exams.', 'icon' => 'bi-book', 'icon_bg' => 'bg-icon-navy',
            'mcq_count' => 3, 'topic_count' => 1,
        ];
    }

    /** @return array<string, mixed> */
    private function testType(array $over = []): array {
        return $over + [
            'id' => 1, 'name' => 'MDCAT', 'slug' => 'mdcat',
            'description' => 'Practice MCQs for MDCAT.', 'icon' => 'bi-heart-pulse', 'badge_class' => 'sk-badge-gold',
        ];
    }

    /** @return array<string, mixed> */
    private function topic(array $over = []): array {
        return $over + [
            'id' => 7, 'subject_id' => 1, 'name' => 'Companions & Khulafa-e-Rashideen', 'slug' => 'companions-and-khulafa-e-rashideen',
            'description' => "First paragraph.\n\nSecond paragraph with <b>bold</b> text.", 'icon' => 'bi-journal',
            'difficulty' => 'medium', 'subject_name' => 'Islamic Studies', 'subject_slug' => 'islamic-studies',
            'subject_icon_bg' => 'bg-icon-navy', 'mcq_count' => 3,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function mcqs(): array {
        return [
            ['id' => 11, 'subject_id' => 1, 'topic_id' => 7, 'question_text' => 'Who was the first caliph?', 'explanation' => 'Abu Bakr (RA).', 'difficulty' => 'easy'],
            ['id' => 12, 'subject_id' => 1, 'topic_id' => 7, 'question_text' => self::NASTY, 'explanation' => null, 'difficulty' => 'hard'],
            ['id' => 13, 'subject_id' => 1, 'topic_id' => 7, 'question_text' => 'A question without options', 'explanation' => '', 'difficulty' => 'medium'],
        ];
    }

    /** @return array<int, array<int, array<string, mixed>>> */
    private function options(): array {
        $opt = static fn (int $id, int $mcq, string $label, string $text, int $ok): array => [
            'id' => $id, 'mcq_id' => $mcq, 'label' => $label, 'option_text' => $text, 'is_correct' => $ok, 'sort_order' => $id,
        ];
        return [
            11 => [$opt(1, 11, 'A', 'Abu Bakr', 1), $opt(2, 11, 'B', 'Umar', 0), $opt(3, 11, 'C', 'Uthman', 0), $opt(4, 11, 'D', 'Ali', 0)],
            // 12: no option is marked correct (must not break the page or the schema)
            12 => [$opt(5, 12, 'A', '</script><i>x</i>', 0), $opt(6, 12, 'B', 'Two & two', 0)],
            // 13: no options at all
        ];
    }

    /** @return array<string, int> */
    private function difficulty(int $easy = 1, int $medium = 1, int $hard = 1): array {
        return ['easy' => $easy, 'medium' => $medium, 'hard' => $hard];
    }

    private function render(string $view, array $data): string {
        $level = ob_get_level();
        try {
            $html = View::renderToString($view, $data);
        } finally {
            while (ob_get_level() > $level) ob_end_clean(); // a failed include can leave a buffer open
        }
        $this->assertPageLooksComplete($view, $html);
        return $html;
    }

    private function assertPageLooksComplete(string $view, string $html): void {
        $this->assertStringContainsString('<!DOCTYPE html>', $html, $view);
        $this->assertStringContainsString('</html>', $html, $view);
        $this->assertStringNotContainsString('@section', $html, "$view: directive left in output");
        $this->assertStringNotContainsString('@include', $html, "$view: directive left in output");
        $this->assertStringNotContainsString('@foreach', $html, "$view: directive left in output");
        $this->assertStringNotContainsString('@if', $html, "$view: directive left in output");
        $this->assertStringNotContainsString('{{', $html, "$view: template tag left in output");
        $this->assertStringNotContainsString('<?php', $html, "$view: PHP left in output");
        $this->assertMatchesRegularExpression('#<title>[^<]+</title>#', $html, "$view: empty <title>");
        if ($view !== 'pages.practice') { // the practice page has only an <h2> today (noted in CLAUDE.md)
            $this->assertMatchesRegularExpression('#<h1[ >]#', $html, "$view: no <h1>");
        }
    }

    /** Text of <title> (HTML-decoded). */
    private function titleOf(string $html): string {
        $this->assertSame(1, preg_match('#<title>([^<]*)</title>#', $html, $m));
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }

    private function descriptionOf(string $html): string {
        $this->assertSame(1, preg_match('#<meta name="description" content="([^"]*)"#', $html, $m));
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }

    /** User text with </script> must never close a script tag in the output. */
    private function assertNoScriptBreakout(string $view, string $html): void {
        $this->assertStringNotContainsString('</script><b id="x">', $html, "$view: </script> from data reached the page raw");
        $this->assertStringNotContainsString('<b id="x">', $html, "$view: tag from data reached the page raw");
    }

    // ---- the six pages ----

    public function testTopicShowRenders(): void {
        $html = $this->render('pages.topics.show', ['topic' => $this->topic(), 'mcqs' => $this->mcqs(), 'mcqOptions' => $this->options()]);

        $title = $this->titleOf($html);
        $this->assertStringContainsString('Companions & Khulafa-e-Rashideen MCQs with Answers', $title);
        $this->assertStringEndsWith('| Skoolyst MCQs', $title);
        $this->assertStringContainsString('Practice 3 Islamic Studies questions', $this->descriptionOf($html));
        $this->assertStringContainsString('"@type": "Quiz"', $html);
        $this->assertStringNotContainsString('numberOfQuestions', $html);
        $this->assertNoScriptBreakout('topics.show', $html);
    }

    public function testTopicShowRendersWithoutQuestions(): void {
        $html = $this->render('pages.topics.show', ['topic' => $this->topic(['description' => null]), 'mcqs' => [], 'mcqOptions' => []]);
        $this->assertStringContainsString('No MCQs yet', $html);
        $this->assertStringNotContainsString('"@type": "Quiz"', $html);
    }

    public function testPracticeRenders(): void {
        $html = $this->render('pages.practice', ['topic' => $this->topic(), 'mcqs' => $this->mcqs(), 'mcqOptions' => $this->options()]);

        $this->assertStringContainsString('Practice Companions & Khulafa-e-Rashideen MCQs Online', $this->titleOf($html));
        $this->assertStringContainsString('sk-practice-data', $html);
        $this->assertStringContainsString('"acceptedAnswer"', $html); // question 11 has a correct option
        $this->assertNoScriptBreakout('practice', $html);
    }

    public function testPracticeRendersWithoutQuestions(): void {
        $html = $this->render('pages.practice', ['topic' => $this->topic(), 'mcqs' => [], 'mcqOptions' => []]);
        $this->assertStringNotContainsString('sk-practice-data', $html);
    }

    public function testPracticeRendersForALoggedInUser(): void {
        $_SESSION['user'] = ['id' => 5, 'name' => 'Test User', 'email' => 'u@example.test', 'role' => 'user'];
        $html = $this->render('pages.practice', ['topic' => $this->topic(), 'mcqs' => $this->mcqs(), 'mcqOptions' => $this->options()]);
        // the URL sits inside a JSON string, where json_encode writes "/" as "\/"
        $this->assertStringContainsString('/practice/companions-and-khulafa-e-rashideen/submit', str_replace('\\/', '/', $html));
    }

    public function testTestTypeShowRenders(): void {
        $html = $this->render('pages.test-types.show', [
            'testType' => $this->testType(),
            'relatedSubjects' => [$this->subject()],
            'popularTopics' => [$this->topic()],
            'mcqCount' => 120,
            'topicCount' => 9,
            'mockTestCount' => 3,
        ]);

        $this->assertStringContainsString('MDCAT MCQs', $this->titleOf($html));
        $this->assertStringContainsString(
            'MDCAT MCQs with answers: 120 practice questions across 9 topics, plus 3 mock tests.',
            $this->descriptionOf($html)
        );
    }

    public function testTestTypeShowDescriptionForEveryMockTestCount(): void {
        $cases = [
            0 => null,                      // never "plus 0 mock tests"
            1 => ', plus 1 mock test.',     // singular
            3 => ', plus 3 mock tests.',
        ];
        foreach ($cases as $count => $expected) {
            $html = $this->render('pages.test-types.show', [
                'testType' => $this->testType(), 'relatedSubjects' => [], 'popularTopics' => [],
                'mcqCount' => 10, 'topicCount' => 2, 'mockTestCount' => $count,
            ]);
            $description = $this->descriptionOf($html);
            if ($expected === null) {
                $this->assertStringNotContainsString('mock test', $description, "count $count");
            } else {
                $this->assertStringContainsString($expected, $description, "count $count");
            }
            $this->assertStringContainsString('No subjects linked yet', $html, "count $count"); // empty-state branch
            $this->assertStringContainsString('No topics yet', $html, "count $count");
        }
    }

    public function testTestTypeSubjectTopicRenders(): void {
        $html = $this->render('pages.test-types.subject-topic', [
            'testType' => $this->testType(), 'subject' => $this->subject(), 'topic' => $this->topic(),
            'mcqs' => $this->mcqs(), 'mcqOptions' => $this->options(),
        ]);

        $this->assertStringContainsString('MCQs', $this->titleOf($html));
        // canonical points at the plain topic URL
        $this->assertStringContainsString('<link rel="canonical" href="https://mcqs.test/topics/companions-and-khulafa-e-rashideen"', $html);
        $this->assertNoScriptBreakout('test-types.subject-topic', $html);
    }

    public function testSubjectShowRenders(): void {
        $html = $this->render('pages.subjects.show', [
            'subject' => $this->subject(),
            'topics' => [$this->topic()],
            'difficulty' => $this->difficulty(),
            'relatedTestTypes' => [$this->testType()],
            'mcqCount' => 3, 'topicCount' => 1, 'mockTestCount' => 2,
        ]);

        $this->assertStringContainsString('Islamic Studies MCQs with Answers', $this->titleOf($html));
        $this->assertStringContainsString('Islamic Studies MCQs with answers: Islamic Studies MCQs for exams.', $this->descriptionOf($html));
    }

    public function testSubjectShowRendersWithNothingLinked(): void {
        $html = $this->render('pages.subjects.show', [
            'subject' => $this->subject(['description' => null]),
            'topics' => [], 'difficulty' => $this->difficulty(0, 0, 0), 'relatedTestTypes' => [],
            'mcqCount' => 0, 'topicCount' => 0, 'mockTestCount' => 0,
        ]);
        $this->assertStringContainsString('No topics yet', $html);
        $this->assertStringContainsString('No MCQs yet for this subject.', $html);
    }

    public function testSubjectTestRenders(): void {
        $html = $this->render('pages.subject-test', [
            'testType' => $this->testType(), 'subject' => $this->subject(),
            'topics' => [$this->topic()], 'difficulty' => $this->difficulty(), 'mcqCount' => 3,
        ]);

        $this->assertStringContainsString('MDCAT Islamic Studies MCQs with Answers', $this->titleOf($html));
        $this->assertStringContainsString('3 practice questions', $this->descriptionOf($html));
    }

    public function testSubjectTestRendersWithoutTopics(): void {
        $html = $this->render('pages.subject-test', [
            'testType' => $this->testType(), 'subject' => $this->subject(),
            'topics' => [], 'difficulty' => $this->difficulty(0, 0, 0), 'mcqCount' => 0,
        ]);
        $this->assertStringContainsString('No topics yet', $html);
    }

    public function testEveryPageHasAtMostOneRobotsAndCanonicalTag(): void {
        $html = $this->render('pages.topics.show', ['topic' => $this->topic(), 'mcqs' => $this->mcqs(), 'mcqOptions' => $this->options()]);
        $this->assertSame(1, substr_count($html, '<link rel="canonical"'));
        $this->assertSame(1, substr_count($html, '<meta name="robots"'));
        $this->assertStringContainsString('index, follow', $html);
    }
}
