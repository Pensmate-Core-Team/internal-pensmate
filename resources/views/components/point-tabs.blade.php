<nav class="status-tabs mb-6" aria-label="Bagian poin keaktifan">
    @foreach([
        ['points.index', 'points.index', 'Poin saya', ! auth()->user()->isAdmin()],
        ['points.summary', 'points.summary|points.members.*', 'Rekap', auth()->user()->can('verify-points')],
        ['points.verification.index', 'points.verification.*', 'Verifikasi', auth()->user()->can('verify-points')],
        ['points.corrections.index', 'points.corrections.*', 'Koreksi', auth()->user()->can('manage-points')],
        ['points.rules.index', 'points.rules.*', 'Aturan', auth()->user()->can('manage-points')],
    ] as [$route, $pattern, $label, $allowed])
        @continue(! $allowed)
        @php($current = request()->routeIs(...explode('|', $pattern)))
        <a href="{{ route($route) }}" @class(['selected' => $current]) @if($current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
