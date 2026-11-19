<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Reseller Catalog</title>
    <style>
        @page { margin: 30pt 34pt 43pt; }
        body { margin: 0; color: #1b2116; font: 9pt "DejaVu Sans", sans-serif; }
        .page { page-break-inside: avoid; }
        .next-page { page-break-before: always; }
        .header { background: #151914; color: #fff; padding: 15pt 18pt 14pt; margin-bottom: 15pt; border-bottom: 3pt solid #a1d348; }
        .header h1 { font-size: 25pt; margin: 0 0 3pt; }
        .header p { margin: 0; color: #d5dfca; }
        .grid { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .grid td { width: 50%; padding: 0 6pt 10pt; vertical-align: top; }
        .grid td:first-child { padding-left: 0; }
        .grid td:last-child { padding-right: 0; }
        .card { border: 0.6pt solid #dce2d5; }
        .photo { height: 111pt; width: 100%; background: #f0f3e9; text-align: center; line-height: 111pt; color: #56624a; }
        .photo img { max-width: 100%; max-height: 111pt; vertical-align: middle; }
        .info { min-height: 63pt; padding: 8pt 11pt; }
        .brand { margin: 0; color: #4c5942; word-wrap: break-word; }
        .name { margin: 1pt 0 4pt; font-size: 12pt; line-height: 1.18; word-wrap: break-word; }
        .price { margin: 0; font-size: 12pt; font-weight: bold; color: #395216; }
        .placeholder { display: block; padding-top: 49pt; line-height: 12pt; color: #56624a; font-size: 8pt; }
        .footer { position: fixed; bottom: -23pt; left: 0; width: 100%; padding-top: 6pt; border-top: 0.6pt solid #dce2d5; color: #56624a; font-size: 8pt; }
    </style>
</head>
<body>
    <footer class="footer">Prices and availability are subject to change.</footer>
    @foreach ($pages as $page)
        <div class="page {{ $loop->first ? '' : 'next-page' }}">
            <header class="header">
                <h1>Reseller Catalog</h1>
                <p>On-hand watches &nbsp;·&nbsp; {{ $generated->format('d M Y') }}</p>
            </header>
            <table class="grid" role="presentation">
                @foreach ($page->chunk(2) as $row)
                    <tr>
                        @foreach ($row as $watch)
                            <td>
                                <div class="card">
                                    <div class="photo">
                                        @if ($watch['photo'])
                                            <img src="{{ $watch['photo'] }}" alt="">
                                        @else
                                            <span class="placeholder">Photo unavailable</span>
                                        @endif
                                    </div>
                                    <div class="info">
                                        <p class="brand">{{ $watch['brand'] }}</p>
                                        <h2 class="name">{{ $watch['name'] }}</h2>
                                        <p class="price">PHP {{ $watch['price'] }}</p>
                                    </div>
                                </div>
                            </td>
                        @endforeach
                        @if ($row->count() === 1)
                            <td></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach
</body>
</html>
