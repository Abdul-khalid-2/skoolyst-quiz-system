<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Services;

use PHPUnit\Framework\TestCase;
use Skoolyst\Services\ScoringService;

final class ScoringServiceTest extends TestCase {
    /** Questions 1..4; the correct option of question N is N0 (10, 20, 30, 40), wrong ones are N1, N2. */
    private function options(): array {
        $opts = [];
        foreach ([1, 2, 3, 4] as $q) {
            $opts[$q] = [
                ['id' => $q * 10, 'is_correct' => 1],
                ['id' => $q * 10 + 1, 'is_correct' => 0],
                ['id' => $q * 10 + 2, 'is_correct' => 0],
            ];
        }
        return $opts;
    }

    // ---- practice ----

    public function testPracticeAllCorrectIs100Percent(): void {
        $r = ScoringService::practice([1, 2, 3, 4], [1 => 10, 2 => 20, 3 => 30, 4 => 40], $this->options());
        $this->assertSame(4, $r['total']);
        $this->assertSame(4, $r['correct']);
        $this->assertSame(100.0, $r['scorePercent']);
    }

    public function testPracticeHalfCorrect(): void {
        $r = ScoringService::practice([1, 2, 3, 4], [1 => 10, 2 => 21, 3 => 30, 4 => 42], $this->options());
        $this->assertSame(2, $r['correct']);
        $this->assertSame(50.0, $r['scorePercent']);
        $this->assertSame([true, false, true, false], array_column($r['rows'], 'is_correct'));
    }

    public function testPracticeUnansweredIsWrongAndKeepsNullOption(): void {
        $r = ScoringService::practice([1, 2], [1 => 10], $this->options());
        $this->assertSame(1, $r['correct']);
        $this->assertNull($r['rows'][1]['option_id']);
        $this->assertFalse($r['rows'][1]['is_correct']);
    }

    public function testPracticeOptionFromAnotherQuestionDoesNotCount(): void {
        // 20 is the correct option of question 2, not of question 1.
        $r = ScoringService::practice([1], [1 => 20], $this->options());
        $this->assertSame(0, $r['correct']);
        $this->assertSame(0.0, $r['scorePercent']);
    }

    public function testPracticeGarbageAnswersAreWrongNotErrors(): void {
        $r = ScoringService::practice([1, 2], [1 => 'abc', 2 => ['x']], $this->options());
        $this->assertSame(0, $r['correct']);
    }

    public function testPracticeRoundsToTwoDecimals(): void {
        $opts = $this->options();
        $r = ScoringService::practice([1, 2, 3], [1 => 10], $opts);
        $this->assertSame(33.33, $r['scorePercent']);
    }

    public function testPracticeWithNoQuestionsDoesNotDivideByZero(): void {
        $r = ScoringService::practice([], [], []);
        $this->assertSame(0, $r['total']);
        $this->assertSame(0.0, $r['scorePercent']);
    }

    public function testPracticeRowsKeepQuestionOrder(): void {
        $r = ScoringService::practice([3, 1, 2], [], $this->options());
        $this->assertSame([3, 1, 2], array_column($r['rows'], 'mcq_id'));
    }

    // ---- mock test ----

    public function testMockWithoutNegativeMarkingWrongCostsNothing(): void {
        $r = ScoringService::mockTest([1, 2, 3, 4], [1 => 10, 2 => 21, 3 => 31, 4 => 40], [], $this->options(), false);
        $this->assertSame(2, $r['correct']);
        $this->assertSame(2.0, $r['netScore']);
        $this->assertSame(50.0, $r['scorePercent']);
    }

    public function testMockNegativeMarkingTakesQuarterPerWrongAnswer(): void {
        // 5 questions: 3 correct, 1 wrong, 1 skipped -> 3 - 0.25 = 2.75 -> 55%.
        $opts = $this->options();
        $opts[5] = [['id' => 50, 'is_correct' => 1], ['id' => 51, 'is_correct' => 0]];
        $r = ScoringService::mockTest([1, 2, 3, 4, 5], [1 => 10, 2 => 20, 3 => 30, 4 => 41], [], $opts, true);
        $this->assertSame(3, $r['correct']);
        $this->assertSame(2.75, $r['netScore']);
        $this->assertSame(55.0, $r['scorePercent']);
    }

    public function testMockSkippedQuestionsAreNotPenalised(): void {
        $r = ScoringService::mockTest([1, 2, 3, 4], [1 => 10], [], $this->options(), true);
        $this->assertSame(1.0, $r['netScore']);
        $this->assertSame(25.0, $r['scorePercent']);
    }

    public function testMockPercentNeverGoesBelowZero(): void {
        $r = ScoringService::mockTest([1, 2], [1 => 11, 2 => 21], [], $this->options(), true);
        $this->assertSame(-0.5, $r['netScore']);
        $this->assertSame(0.0, $r['scorePercent']);
    }

    public function testMockMarkedForReviewFlags(): void {
        $r = ScoringService::mockTest([1, 2, 3], [], ['1' => true, '2' => 0, '3' => '1'], $this->options(), false);
        $this->assertSame([true, false, true], array_column($r['rows'], 'marked'));
    }

    public function testMockAnswerFromJsonStringKeysStillMatches(): void {
        // Answers arrive via json_decode, so keys are strings in JSON but numeric strings become ints in PHP arrays.
        $answers = json_decode('{"1":10,"2":"20"}', true);
        $r = ScoringService::mockTest([1, 2], $answers, [], $this->options(), false);
        $this->assertSame(2, $r['correct']);
    }

    public function testMockWithNoQuestionsDoesNotDivideByZero(): void {
        $r = ScoringService::mockTest([], [], [], [], true);
        $this->assertSame(0.0, $r['scorePercent']);
    }
}
