<html><head><meta charset="utf-8"><style>
    body { font-family: hindsiliguri; font-size: 10pt; color: #000; }
    .head { border-bottom: 3px solid #FFD300; padding-bottom: 6px; margin-bottom: 10px; }
    h1 { font-size: 16pt; margin: 0; }
    .muted { color: #555; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #000; color: #fff; text-align: left; padding: 5px; font-size: 9pt; }
    td { border-bottom: 1px solid #ddd; padding: 4px 5px; font-size: 9pt; }
    tr:nth-child(even) td { background: #fafafa; }
    .totals td { font-weight: bold; background: #FFF6C2; }
</style></head><body>
<div class="head">
    <h1>{{ brand_name() }} – {{ $report['title'] }}</h1>
    <div class="muted">{{ $from }} → {{ $to }} · {{ __('finance.generated_at', ['date' => now()->format('d/m/Y h:i A')]) }}</div>
</div>
<table>
    <thead><tr>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
    <tbody>
        @forelse ($report['rows'] as $row)
            <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($report['columns']) }}">–</td></tr>
        @endforelse
    </tbody>
</table>
@if ($report['totals'])
    <br><table class="totals">@foreach ($report['totals'] as $k => $v)<tr><td>{{ $k }}</td><td style="text-align:right">{{ $v }}</td></tr>@endforeach</table>
@endif
</body></html>
