<?php
declare(strict_types=1);

namespace Skoolyst\Services;

/**
 * Pure scoring rules for practice quizzes and mock tests (no database, no session), so they can be unit tested.
 *
 * $answers is [mcqId => selectedOptionId]; $optionsByMcq is [mcqId => [['id' => .., 'is_correct' => 0|1], ...]]
 * (the shape returned by Mcq::getOptionsForMany()). Unanswered questions and option ids that do not belong
 * to the question simply count as wrong.
 */
final class ScoringService {
    /** Marks taken off for each wrong answer in a mock test with negative marking on. */
    public const NEGATIVE_MARK = 0.25;

    /**
     * @param int[] $mcqIds
     * @return array{total:int, correct:int, scorePercent:float, rows:array<int, array{mcq_id:int, option_id:?int, is_correct:bool}>}
     */
    public static function practice(array $mcqIds, array $answers, array $optionsByMcq): array {
        $correct = 0;
        $rows = [];

        foreach ($mcqIds as $mcqId) {
            $mcqId = (int) $mcqId;
            $selected = isset($answers[$mcqId]) ? (int) $answers[$mcqId] : null;
            $isCorrect = self::isCorrect($selected, $optionsByMcq[$mcqId] ?? []);

            if ($isCorrect) $correct++;
            $rows[] = ['mcq_id' => $mcqId, 'option_id' => $selected, 'is_correct' => $isCorrect];
        }

        $total = count($mcqIds);
        return [
            'total' => $total,
            'correct' => $correct,
            'scorePercent' => $total > 0 ? round($correct / $total * 100, 2) : 0.0,
            'rows' => $rows,
        ];
    }

    /**
     * Mock test: +1 per correct answer; with negative marking, -0.25 per wrong ANSWERED question
     * (skipped questions cost nothing); the percentage never goes below 0.
     *
     * @param int[] $questionIds
     * @return array{total:int, correct:int, netScore:float, scorePercent:float, rows:array<int, array{mcq_id:int, option_id:?int, is_correct:bool, marked:bool}>}
     */
    public static function mockTest(array $questionIds, array $answers, array $marked, array $optionsByMcq, bool $negativeMarking): array {
        $correct = 0;
        $net = 0.0;
        $rows = [];

        foreach ($questionIds as $mcqId) {
            $mcqId = (int) $mcqId;
            $selected = isset($answers[$mcqId]) ? (int) $answers[$mcqId] : null;
            $isMarked = !empty($marked[$mcqId]);
            $isCorrect = self::isCorrect($selected, $optionsByMcq[$mcqId] ?? []);

            if ($isCorrect) {
                $correct++;
                $net += 1;
            } elseif ($selected !== null && $negativeMarking) {
                $net -= self::NEGATIVE_MARK;
            }

            $rows[] = ['mcq_id' => $mcqId, 'option_id' => $selected, 'is_correct' => $isCorrect, 'marked' => $isMarked];
        }

        $total = count($questionIds);
        return [
            'total' => $total,
            'correct' => $correct,
            'netScore' => $net,
            'scorePercent' => $total > 0 ? round(max(0, $net) / $total * 100, 2) : 0.0,
            'rows' => $rows,
        ];
    }

    /** @param array<int, array<string, mixed>> $options */
    private static function isCorrect(?int $selectedOptionId, array $options): bool {
        if ($selectedOptionId === null) return false;

        foreach ($options as $option) {
            if ((int) $option['id'] === $selectedOptionId) {
                return (int) $option['is_correct'] === 1;
            }
        }
        return false;
    }
}
