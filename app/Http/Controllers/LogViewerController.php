<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class LogViewerController extends Controller
{
    // Never load the whole file — cap the tail we read. laravel.log is ~24 MB; this keeps us OOM-safe.
    private const MAX_TAIL_BYTES = 262144; // 256 KB
    private const MAX_LINES      = 1000;
    private const DEFAULT_LINES  = 200;

    public function index(Request $request): View
    {
        // Defense in depth: the route is role:admin-gated, but re-check here so the
        // controller stays safe even if a future route edit drops the middleware.
        abort_unless((bool) $request->user()?->hasRole('admin'), 403);

        // Hardcoded path. NEVER derive the file from request input — that would be
        // path traversal → arbitrary file read (e.g. ?file=../../.env).
        $path = storage_path('logs/laravel.log');

        $lines = max(1, min(self::MAX_LINES, $request->integer('lines', self::DEFAULT_LINES)));

        $entries = array_map(fn (string $l) => $this->redact($l), $this->tail($path, $lines));

        return view('logs.index', [
            'entries' => $entries,
            'lines'   => $lines,
            'exists'  => is_file($path),
            'size'    => is_file($path) ? filesize($path) : 0,
            'updated' => is_file($path) ? date('Y-m-d H:i:s', filemtime($path)) : null,
        ]);
    }

    // Read only the last MAX_TAIL_BYTES and return up to $lines lines.
    private function tail(string $path, int $lines): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $size = filesize($path);
        $fh   = fopen($path, 'rb');
        if ($fh === false) {
            return [];
        }

        $seek = max(0, $size - self::MAX_TAIL_BYTES);
        fseek($fh, $seek);
        $data = stream_get_contents($fh);
        fclose($fh);

        // If we seeked into the middle of a line, drop the partial first line.
        if ($seek > 0 && ($nl = strpos($data, "\n")) !== false) {
            $data = substr($data, $nl + 1);
        }

        $all = preg_split("/\r?\n/", rtrim($data, "\r\n"));

        return $all === false ? [] : array_slice($all, -$lines);
    }

    // Best-effort redaction of obvious secret-looking assignments. NOT a substitute
    // for keeping secrets out of logs — just narrows the blast radius of this viewer.
    private function redact(string $line): string
    {
        return preg_replace(
            '/\b([A-Za-z0-9_]*(?:KEY|SECRET|PASSWORD|PASSWD|TOKEN|APIKEY|DSN)[A-Za-z0-9_]*)(["\']?\s*[=:]\s*["\']?)\S+/i',
            '$1$2[REDACTED]',
            $line
        ) ?? $line;
    }
}
