<x-app-sidebar-layout title="Logs">

    @push('head')
    <style>
      .log-meta{display:flex;gap:16px;flex-wrap:wrap;align-items:center;margin-bottom:16px;color:var(--muted);font-size:13px}
      .log-form{display:flex;gap:10px;align-items:center;margin-bottom:16px}
      .log-form select{font-family:'Sora',sans-serif;font-size:14px;color:var(--text);background:var(--surface);border:1px solid var(--line);border-radius:9px;padding:9px 12px;outline:none}
      .log-view{background:#0b0f17;border:1px solid var(--line);border-radius:11px;padding:16px;overflow:auto;max-height:70vh}
      .log-view pre{margin:0;font-family:ui-monospace,Menlo,monospace;font-size:12.5px;line-height:1.55;color:#cbd5e1;white-space:pre-wrap;word-break:break-word}
      .log-empty{color:var(--muted);font-style:italic}
    </style>
    @endpush

    <h1 style="font-size:22px;margin-bottom:6px">Application logs</h1>
    <p style="color:var(--muted);font-size:13px;margin-bottom:18px">
        Read-only tail of <code>storage/logs/laravel.log</code> — admin only.
    </p>

    <div class="log-meta">
        @if($exists)
            <span>Size: {{ number_format($size / 1024, 1) }} KB</span>
            <span>Updated: {{ $updated }}</span>
            <span>Last {{ $lines }} lines</span>
        @else
            <span class="log-empty">Log file not found.</span>
        @endif
    </div>

    <form method="GET" action="{{ route('logs.index') }}" class="log-form">
        <label for="lines" style="color:var(--muted);font-size:13px">Lines:</label>
        <select name="lines" id="lines" onchange="this.form.submit()">
            @foreach([50, 100, 200, 500, 1000] as $n)
                <option value="{{ $n }}" @selected($lines === $n)>{{ $n }}</option>
            @endforeach
        </select>
        <noscript><button type="submit">Show</button></noscript>
    </form>

    <div class="log-view">
        @if(count($entries))
            <pre>{{ implode("\n", $entries) }}</pre>
        @else
            <p class="log-empty">No log entries.</p>
        @endif
    </div>

</x-app-sidebar-layout>
