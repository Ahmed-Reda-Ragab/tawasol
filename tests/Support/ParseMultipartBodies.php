<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser tests only (tests/Pest.php): reads a multipart/form-data body into the request's
 * input and files, the way PHP itself does under a real web server.
 *
 * The browser plugin serves the app inside the Pest process and parses only url-encoded
 * bodies, so a form the page sends with fetch(new FormData(form)), such as an editor save,
 * would reach Laravel without its fields or its _method. Runs first, before anything reads
 * the request's method.
 */
final class ParseMultipartBodies
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $boundary = $this->boundary((string) $request->headers->get('Content-Type'));

        if ($boundary !== null && $request->request->count() === 0 && $request->files->count() === 0) {
            [$fields, $files] = $this->parse($request->getContent(), $boundary);

            $request->request->replace($fields);
            $request->files->replace($files);
            $request->setMethod('POST');
        }

        return $next($request);
    }

    private function boundary(string $contentType): ?string
    {
        if (preg_match('/^multipart\/form-data;.*boundary="?([^";]+)"?/i', $contentType, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    /**
     * The fields, nested as PHP nests them (content[ar][title]), and the uploaded files.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function parse(string $body, string $boundary): array
    {
        $pairs = [];
        $files = [];

        foreach (explode('--'.$boundary, $body) as $part) {
            if (! str_contains($part, "\r\n\r\n")) {
                continue;
            }

            [$headers, $value] = explode("\r\n\r\n", ltrim($part, "\r\n"), 2);
            $value = (string) preg_replace('/\r\n$/', '', $value);

            if (preg_match('/name="([^"]*)"/i', $headers, $name) !== 1) {
                continue;
            }

            if (preg_match('/filename="([^"]*)"/i', $headers, $filename) !== 1) {
                $pairs[] = rawurlencode($name[1]).'='.rawurlencode($value);

                continue;
            }

            if ($filename[1] !== '') {
                $path = (string) tempnam(sys_get_temp_dir(), 'browser-upload-');
                file_put_contents($path, $value);
                $mimeType = preg_match('/Content-Type:\s*([^\r\n]+)/i', $headers, $type) === 1 ? trim($type[1]) : null;
                $files[$name[1]] = new UploadedFile($path, $filename[1], $mimeType, null, true);
            }
        }

        parse_str(implode('&', $pairs), $fields);

        /** @var array<string, mixed> $fields */
        return [$fields, $files];
    }
}
