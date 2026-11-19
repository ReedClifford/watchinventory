<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Watch Inventory Report</title>
    <style>
        @page { margin: 30pt 36pt 42pt; }
        body { margin: 0; color: #22231f; font: 9pt "DejaVu Sans", sans-serif; }
        .cover { background: #22231f; color: #fff; padding: 17pt 20pt; }
        .cover h1 { font-size: 23pt; margin: 0 0 5pt; }
        .cover p { color: #eee5d7; margin: 0; font-size: 9pt; }
        .summary { width: 100%; table-layout: fixed; border-spacing: 0; margin: 13pt 0 17pt; }
        .summary td { padding: 8pt 12pt; background: #f0e8da; border-right: 3pt solid white; }
        .summary td:last-child { border: 0; }
        .count { font-weight: bold; font-size: 16pt; }
        .label { color: #61625b; }
        .records { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .records th, .records td { padding: 6pt 7pt; text-align: left; word-wrap: break-word; }
        .records th { background: #eeeae1; color: #493821; }
        .records td { border-bottom: 0.5pt solid #e5e1d8; }
        .records tbody tr:nth-child(even) td { background: #f7f6f2; }
        .records .price { text-align: right; white-space: nowrap; }
        .brand { color: #61625b; font-size: 8pt; }
        .empty { color: #61625b; padding: 18pt 0; }
        .footer { position: fixed; bottom: -24pt; left: 0; width: 100%; border-top: 0.5pt solid #e5e1d8; padding-top: 6pt; color: #61625b; font-size: 8pt; }
    </style>
</head>
<body>
    <footer class="footer">Watch Inventory · {{ $generated->format('d M Y') }}</footer>

    <header class="cover">
        <h1>Watch Inventory Report</h1>
        <p>{{ $generated->format('d M Y, g:i A') }} Manila time &nbsp;·&nbsp; All stock statuses</p>
    </header>

    <table class="summary" aria-label="Stock totals">
        <tr>
            @foreach ($statuses as $key => $label)
                <td><div class="label">{{ $label }}</div><div class="count">{{ number_format($groups->get($key, collect())->count()) }}</div></td>
            @endforeach
        </tr>
    </table>

    @if ($groups->isEmpty())
        <p class="empty">There are no watches in inventory yet.</p>
    @else
        <table class="records">
            <thead>
                <tr>
                    <th style="width: 20%">Watch</th>
                    <th style="width: 14%">Serial number</th>
                    <th style="width: 13%">RFID</th>
                    <th style="width: 17%">Status</th>
                    <th class="price" style="width: 14%">Reseller price (PHP)</th>
                    <th style="width: 11%">ETA</th>
                    <th style="width: 11%">Received</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($statuses as $key => $label)
                    @foreach ($groups->get($key, collect()) as $watch)
                        <tr>
                            <td><strong>{{ $watch->name }}</strong><br><span class="brand">{{ $watch->brand }}</span></td>
                            <td>{{ $watch->serial }}</td>
                            <td>{{ $watch->rfid }}</td>
                            <td>
                                {{ $label }}
                                @if ($watch->reserved_by)
                                    <br><span class="brand">Reserved by {{ $watch->reserved_by }}</span>
                                @endif
                                @if ($watch->buyer_name)
                                    <br><span class="brand">Buyer {{ $watch->buyer_name }}</span>
                                @endif
                            </td>
                            <td class="price">{{ number_format($watch->reseller_price, 2) }}</td>
                            <td>{{ $watch->eta ? \Illuminate\Support\Carbon::parse($watch->eta)->format('d M Y') : '—' }}</td>
                            <td>{{ $watch->received_on ? \Illuminate\Support\Carbon::parse($watch->received_on)->format('d M Y') : '—' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
