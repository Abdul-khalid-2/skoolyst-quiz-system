<?php
/**
 * Agent/crawler discovery helpers: RFC 8288 Link header and Markdown for the homepage on request.
 * The Markdown version only repeats text that is on the HTML homepage (same data, no ads, no extras).
 */

/** Paths that are private, per-user or noindex: they get no discovery Link header. */
function discovery_is_private_path(string $path): bool {
    return (bool) preg_match(
        '#^/(dashboard|login|register|logout|auth|ads|search|api)(/|$)|^/mock-tests/[^/]+/(take|result)$|^/topics/[^/]+/result$#',
        $path
    );
}

/** Value of the `Link` response header for a path, or '' when none should be sent. */
function discovery_link_header(string $path, ?string $origin = null): string {
    $path = $path === '' ? '/' : $path;
    if (discovery_is_private_path($path)) return '';

    $origin = rtrim($origin ?? base_url(), '/');
    $links = ['<' . $origin . '/llms.txt>; rel="describedby"; type="text/plain"'];
    if ($path === '/') {
        $links[] = '<' . $origin . '/>; rel="alternate"; type="text/markdown"';
    }
    return implode(', ', $links);
}

/** Sends the Link header (GET/HEAD only). Called once from public/index.php. */
function send_discovery_headers(string $method, string $path): void {
    if (headers_sent() || !in_array(strtoupper($method), ['GET', 'HEAD'], true)) return;
    $value = discovery_link_header($path);
    if ($value !== '') header('Link: ' . $value, false);
}

/** q-value of one media range in an Accept header, or null when that exact range is not listed. */
function accept_quality(string $accept, string $range): ?float {
    $best = null;
    foreach (explode(',', strtolower(substr($accept, 0, 1000))) as $part) {
        $bits = array_map('trim', explode(';', $part));
        if (($bits[0] ?? '') !== $range) continue;
        $q = 1.0;
        foreach (array_slice($bits, 1) as $param) {
            if (str_starts_with($param, 'q=')) $q = max(0.0, min(1.0, (float) substr($param, 2)));
        }
        $best = max($best ?? 0.0, $q);
    }
    return $best;
}

/**
 * True only when the client explicitly asks for text/markdown and prefers it over HTML.
 * Browsers (text/html first, then *\/*) always get HTML.
 */
function request_accepts_markdown(string $accept): bool {
    $markdown = accept_quality($accept, 'text/markdown') ?? 0.0;
    if ($markdown <= 0.0) return false;

    $html = accept_quality($accept, 'text/html')
        ?? accept_quality($accept, 'text/*')
        ?? accept_quality($accept, '*/*')
        ?? 0.0;
    return $markdown > $html;
}

/** Plain text that is safe inside Markdown (one line, no HTML, markup characters escaped). */
function md_text(?string $text, int $max = 0): string {
    $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if ($max > 0 && mb_strlen($text) > $max) $text = rtrim(mb_substr($text, 0, $max - 1)) . '…';
    return (string) preg_replace('/([\\\\`*_\[\]<>#|])/u', '\\\\$1', $text);
}

/**
 * Markdown version of the homepage. $data is the same payload the HTML page gets
 * (testTypes, subjects, popularSubjects, stats). $urls carries absolute links:
 * test_types, mock_tests, subjects, search, about, contact, privacy, terms and the
 * callables subject(slug) and test_type(slug).
 */
function home_markdown(array $data, array $urls, string $email = '', string $phone = '', string $phoneDisplay = ''): string {
    $out = [];
    $out[] = '# Master Your Exams with Skoolyst MCQs';
    $out[] = '*Practice. Learn. Improve.*';
    $out[] = 'Practice thousands of educational MCQs and prepare for your exams with Skoolyst. Interactive practice tests, detailed explanations, and real exam-like mock tests.';
    $out[] = '- [Start Practicing](' . $urls['test_types'] . ')' . "\n" . '- [Explore Mock Tests](' . $urls['mock_tests'] . ')';

    $out[] = '## Find MCQs to Practice';
    $out[] = 'Search across thousands of MCQs by subject, topic, or keyword: [Search](' . $urls['search'] . ')';
    $popular = [];
    foreach ($data['popularSubjects'] ?? [] as $s) {
        $popular[] = '[' . md_text($s['name'] ?? '') . '](' . $urls['subject']((string) ($s['slug'] ?? '')) . ')';
    }
    if ($popular) $out[] = 'Popular: ' . implode(', ', $popular);

    $stats = $data['stats'] ?? [];
    $out[] = '## A Growing MCQ Library';
    $out[] = 'Thousands of questions across multiple subjects and test types';
    $out[] = '- Total MCQs: ' . (int) ($stats['mcqs'] ?? 0) . "\n" . '- Subjects: ' . (int) ($stats['subjects'] ?? 0)
        . "\n" . '- Topics: ' . (int) ($stats['topics'] ?? 0) . "\n" . '- Test Types: ' . (int) ($stats['testTypes'] ?? 0);

    $card = static function (array $item, string $url): string {
        $line = '- [' . md_text($item['name'] ?? '') . '](' . $url . ')';
        $desc = md_text($item['description'] ?? '', 200);
        if ($desc !== '') $line .= ': ' . $desc;
        return $line . ' (' . (int) ($item['topics'] ?? $item['topic_count'] ?? $item['subject_count'] ?? 0) . ' Topics, '
            . (int) ($item['mcq_count'] ?? 0) . ' MCQs)';
    };

    if (!empty($data['testTypes'])) {
        $out[] = '## Test Types';
        $out[] = 'Choose your exam and start practicing. [View All](' . $urls['test_types'] . ')';
        $out[] = implode("\n", array_map(fn($t) => $card($t, $urls['test_type']((string) ($t['slug'] ?? ''))), $data['testTypes']));
    }
    if (!empty($data['subjects'])) {
        $out[] = '## Subjects';
        $out[] = 'Browse MCQs by subject area. [View All](' . $urls['subjects'] . ')';
        $out[] = implode("\n", array_map(fn($s) => $card($s, $urls['subject']((string) ($s['slug'] ?? ''))), $data['subjects']));
    }

    $out[] = '## How It Works';
    $out[] = "1. Choose a Test Type: Select from MDCAT, ECAT, School Exams, or browse by subject.\n"
        . "2. Practice MCQs: Answer questions, get instant feedback, and read detailed explanations.\n"
        . "3. Take Mock Tests: Simulate real exams with timed mock tests and track your performance.";

    $out[] = '## Ready to Start Your Exam Preparation?';
    $out[] = 'Join thousands of students who are already practicing with Skoolyst MCQs.';

    $links = ['- [About](' . $urls['about'] . ')', '- [Contact](' . $urls['contact'] . ')',
              '- [Privacy Policy](' . $urls['privacy'] . ')', '- [Terms](' . $urls['terms'] . ')'];
    if ($email !== '') $links[] = '- Email: [' . md_text($email) . '](mailto:' . $email . ')';
    if ($phone !== '') $links[] = '- Phone: [' . md_text($phoneDisplay !== '' ? $phoneDisplay : $phone) . '](tel:' . $phone . ')';
    $out[] = '## Links';
    $out[] = implode("\n", $links);

    return implode("\n\n", $out) . "\n";
}
