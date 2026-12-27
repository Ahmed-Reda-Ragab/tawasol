<?php

declare(strict_types=1);

/*
 * Views use Tailwind's logical utilities only (ADR-001), so every screen
 * mirrors correctly between Arabic (RTL) and English (LTR):
 *
 *   ml-/mr- → ms-/me-     pl-/pr- → ps-/pe-     left-/right- → start-/end-
 *   text-left/right → text-start/end     border-l/r → border-s/e
 *   rounded-l/r/tl/tr/bl/br → rounded-s/e/ss/se/es/ee
 *
 * A class behind an rtl: or ltr: variant is a deliberate per-direction
 * override and is allowed.
 */

$physicalUtility = <<<'REGEX'
/
(?<![\w-])
(?<variants>(?:[a-z0-9-]+:)*)
-?
(?<utility>
    (?:scroll-)?[mp][lr]-[\w.\[\]\/%-]+
  | (?:left|right)-[\w.\[\]\/%-]+
  | (?:text|float|clear)-(?:left|right)(?![\w-])
  | (?:border|rounded)-(?:[lr]|[tb][lr])(?![a-z])[\w.\[\]\/%-]*
)
/x
REGEX;

$filesToScan = static function (): array {
    $root = dirname(__DIR__, 2);
    $files = [];

    foreach (['resources/views', 'resources/js'] as $directory) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$directory}", FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->isFile() && preg_match('/\.(blade\.php|js)$/', $file->getFilename())) {
                $files[] = $file->getPathname();
            }
        }
    }

    return $files;
};

test('views and scripts use logical CSS utilities only', function () use ($physicalUtility, $filesToScan): void {
    $root = dirname(__DIR__, 2);
    $violations = [];

    foreach ($filesToScan() as $path) {
        // Blade comments are prose, not markup; blank them but keep line numbers.
        $contents = (string) preg_replace_callback(
            '/\{\{--.*?--\}\}/s',
            static fn (array $comment): string => str_repeat("\n", substr_count($comment[0], "\n")),
            (string) file_get_contents($path),
        );

        preg_match_all($physicalUtility, $contents, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($matches as $match) {
            $variants = $match['variants'][0];

            if (str_contains($variants, 'rtl:') || str_contains($variants, 'ltr:')) {
                continue;
            }

            $line = substr_count($contents, "\n", 0, (int) $match[0][1]) + 1;
            $relativePath = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');
            $violations[] = sprintf('%s:%d  %s', $relativePath, $line, $match[0][0]);
        }
    }

    expect($violations)->toBe([], "Physical CSS utilities found; use the logical ones instead:\n".implode("\n", $violations));
});
