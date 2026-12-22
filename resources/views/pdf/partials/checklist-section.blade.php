{{-- One section of the printed checklist: items on the left, then the status and remarks boxes. --}}
@php
    $twoHeaderRows = filled($section['item_heading']);
@endphp
<table class="section {{ $wide ? 'wide' : '' }}">
    <thead>
        @if ($twoHeaderRows)
            <tr>
                <th class="c-item head-top">{{ $section['item_heading'] }}</th>
                <th rowspan="2" class="c-status">{{ $section['status_heading'] }}</th>
                <th rowspan="2" class="c-remarks">{{ $section['remarks_heading'] }}</th>
            </tr>
            <tr>
                <th class="title">{{ $section['title'] }}</th>
            </tr>
        @else
            <tr>
                <th class="c-item title">{{ $section['title'] }}</th>
                <th class="c-status">{{ $section['status_heading'] }}</th>
                <th class="c-remarks">{{ $section['remarks_heading'] }}</th>
            </tr>
        @endif
    </thead>
    <tbody>
        {{-- The first rows stay with the header: dompdf would otherwise leave a header alone at the foot of a page. --}}
        @if (filled($section['subtitle']))
            <tr class="keep">
                <td class="c-item subtitle">{{ $section['subtitle'] }}</td>
                <td class="c-status"></td>
                <td class="c-remarks"></td>
            </tr>
        @endif
        @foreach ($section['items'] as $item)
            @php
                // A row cannot be split across pages, so a remark typed on many lines is run together to stay on paper.
                $remarks = substr_count(trim($item['remarks']), "\n") < 6
                    ? $item['remarks']
                    : preg_replace('/\s*\R\s*/u', '; ', trim($item['remarks']));
            @endphp
            <tr @class(['keep' => $loop->first])>
                <td @class(['c-item', 'sub' => $item['is_sub_item']])>{{ $item['number'] === null ? '' : ($item['number'] < 10 ? "\u{2007}" : '').$item['number'].' ' }}{{ $item['is_sub_item'] ? '>> ' : '' }}{{ $item['label'] }}</td>
                <td class="c-status">{{ $item['symbol'] }}</td>
                {{-- Kept on one line: pre-line would print the template's own line breaks. --}}
                <td class="c-remarks value">{{ $remarks }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
