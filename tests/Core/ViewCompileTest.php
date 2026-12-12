<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Core;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Skoolyst\Core\View;

/**
 * Every template in resources/views must compile (View::compile) into valid PHP.
 * This catches the 2026-12-12 incident (a function call inside `@section('title', ...)`
 * produced broken PHP and the live pages answered 500) before a deploy, without a database.
 */
final class ViewCompileTest extends TestCase {
    private function compile(string $template): string {
        $method = new ReflectionMethod(View::class, 'compile');
        return (string) $method->invoke(null, $template);
    }

    /** @return list<string> */
    private function viewFiles(): array {
        $dir = dirname(__DIR__, 2) . '/resources/views';
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->getExtension() === 'php') $files[] = $file->getPathname();
        }
        sort($files);
        return $files;
    }

    public function testEveryViewCompilesToValidPhp(): void {
        $files = $this->viewFiles();
        $this->assertGreaterThan(20, count($files));

        foreach ($files as $file) {
            $php = $this->compile((string) file_get_contents($file));
            try {
                token_get_all($php, TOKEN_PARSE);
            } catch (\ParseError $e) {
                $this->fail(basename(dirname($file)) . '/' . basename($file) . ': ' . $e->getMessage() . ' (line ' . $e->getLine() . ')');
            }
        }
        $this->addToAssertionCount(1);
    }

    public function testCompilerWouldCatchAFunctionCallInsideSection(): void {
        // The exact pattern from the incident: the lazy regex stops at the first ")".
        $php = $this->compile("@section('title', title_with_context(\$a, (string) \$b))\n");
        $this->expectException(\ParseError::class);
        token_get_all($php, TOKEN_PARSE);
    }
}
