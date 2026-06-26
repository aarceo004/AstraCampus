<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        table { border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: top; }
        th { background: #e8eef5; font-weight: bold; }
        .num { mso-number-format: "0.00"; text-align: right; }
        .store { font-size: 14px; font-weight: bold; color: #475569; }
        .title { font-size: 18px; font-weight: bold; }
        .meta { color: #475569; }
    </style>
</head>
<body>
    <table>
        @if (($settings['report_show_company_header'] ?? true) !== false)
            <tr>
                <td colspan="{{ count($headers) }}" class="store">{{ $settings['store_name'] ?? 'StoreWise' }}</td>
            </tr>
            @if (! empty($settings['store_address']))
                <tr>
                    <td colspan="{{ count($headers) }}" class="meta">{{ $settings['store_address'] }}</td>
                </tr>
            @endif
            @if (! empty($settings['store_contact_no']) || ! empty($settings['store_tin']))
                <tr>
                    <td colspan="{{ count($headers) }}" class="meta">
                        @if (! empty($settings['store_contact_no']))
                            {{ $settings['store_contact_no'] }}
                        @endif
                        @if (! empty($settings['store_tin']))
                            {{ ! empty($settings['store_contact_no']) ? '    ' : '' }}TIN: {{ $settings['store_tin'] }}
                        @endif
                    </td>
                </tr>
            @endif
            <tr>
                <td colspan="{{ count($headers) }}"></td>
            </tr>
        @endif
        <tr>
            <td colspan="{{ count($headers) }}" class="title">{{ $title }}</td>
        </tr>
        <tr>
            <td colspan="{{ count($headers) }}" class="meta">Generated: {{ $generatedAt }}</td>
        </tr>
        @foreach ($filters as $key => $value)
            @if ($value !== '' && $value !== null && $value !== false)
                <tr>
                    <td colspan="{{ count($headers) }}" class="meta">{{ str_replace('_', ' ', $key) }}: {{ $value === true ? 'Yes' : $value }}</td>
                </tr>
            @endif
        @endforeach
    </table>

    @if ($summary)
        <br>
        <table>
            @foreach ($summary as $label => $value)
                <tr>
                    <th>{{ $label }}</th>
                    <td class="num">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <br>
    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}">No report rows found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
