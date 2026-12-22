@php
    $left = array_values(array_filter($sections, fn (array $section): bool => $section['print_column'] === 'left'));
    $right = array_values(array_filter($sections, fn (array $section): bool => $section['print_column'] === 'right'));

    // On one page the legend and signatures sit left of the last right section.
    $signaturesRow = max(count($left), count($right) - 1);
    $rows = max(count($right), $signaturesRow + 1);
    $fieldRows = max(count($fields['left']), count($fields['right']));
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    @page { margin: 26px 30px 40px 30px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 7pt; line-height: 1; color: #000; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 0; vertical-align: top; word-wrap: break-word; overflow-wrap: anywhere; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }

    .head { border-bottom: 1.5px solid #000; }
    .head td { padding-bottom: 4px; vertical-align: middle; }
    .head-logo { width: 54px; }
    .head-logo img { width: 46px; height: 46px; }
    .head-revision { width: 92px; }
    .head td.head-text { padding-right: 10px; }
    .entity { font-size: 10.5pt; font-weight: bold; text-transform: uppercase; }
    .address { font-size: 8pt; }
    .service { font-size: 8pt; font-weight: bold; font-style: italic; }
    .revision { border: 1px solid #555; padding: 3px 5px; font-size: 6pt; font-weight: bold; }

    h1 { margin: 6px 0 5px 0; text-align: center; font-size: 12.5pt; }

    .fields { table-layout: fixed; margin-bottom: 6px; }
    .fields td { padding: 2px 0 1px 0; vertical-align: bottom; font-weight: bold; }
    .fields td.field-label { width: 21%; }
    .fields td.field-value { width: 27%; border-bottom: 1px solid #000; text-align: center; font-weight: normal; }
    .fields td.field-gap { width: 4%; }

    .columns { table-layout: fixed; }
    .columns > tbody > tr > td.column { width: 50%; }
    .columns > tbody > tr > td.column-left { padding-right: 4px; }
    .columns > tbody > tr > td.column-right { padding-left: 4px; }

    .section { table-layout: fixed; margin-bottom: 6px; border: 1px solid #000; }
    .section th { border: 1px solid #000; padding: 1.5px 3px; text-align: center; vertical-align: middle; font-weight: bold; }
    .section th.head-top { border-bottom: none; }
    .section th.title { text-align: left; border-top: none; }
    .section thead tr, .section tr.keep { page-break-before: avoid; }
    .section td { padding: 1.3px 3px; }
    .section td.c-status, .section td.c-remarks { border: 1px solid #000; text-align: center; }
    .section td.value { white-space: pre-line; }
    .section .c-item { width: 58%; }
    .section .c-status { width: 14%; }
    .section .c-remarks { width: 28%; }
    .section.wide .c-item { width: 44%; }
    .section.wide .c-status { width: 10%; }
    .section.wide .c-remarks { width: 46%; }
    /* The number hangs in the left margin, so wrapped labels line up. */
    .section td.c-item { padding-left: 17pt; text-indent: -14pt; }
    .section td.c-item.sub { padding-left: 18pt; text-indent: 0; }
    .section td.subtitle { padding-left: 14pt; text-indent: 0; font-weight: bold; }

    .sign-off { page-break-inside: avoid; }
    .legend { border: 1px solid #000; border-radius: 8px; padding: 6px 10px; margin-bottom: 10px; }
    .legend-title { font-size: 8pt; font-weight: bold; margin-bottom: 3px; }
    .legend td { padding: 1.5px 0; }
    .legend td.legend-symbol { width: 34px; text-align: center; font-weight: bold; }
    .signatures { table-layout: fixed; }
    .signatures td { text-align: center; }
    .signatures td.signer { width: 47%; }
    .signatures td.signer-gap { width: 6%; }
    .signatures td.role { text-align: left; font-weight: bold; padding-bottom: 20px; }
    .signatures td.line { height: 9px; border-bottom: 1px solid #000; vertical-align: bottom; font-weight: bold; padding: 0 2px 1px 2px; }
    .signatures td.caption { padding: 2px 0 14px 0; }
</style>
</head>
<body>
    <table class="head">
        <tr>
            @if ($logo)
                <td class="head-logo"><img src="{{ $logo }}" alt=""></td>
            @endif
            <td class="head-text">
                <div class="entity">{{ $entity }}</div>
                @if (filled($address))
                    <div class="address">{{ $address }}</div>
                @endif
                @if (filled($serviceLine))
                    <div class="service">{{ $serviceLine }}</div>
                @endif
            </td>
            @if (count($revision))
                <td class="head-revision">
                    <div class="revision">
                        @foreach ($revision as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    </div>
                </td>
            @endif
        </tr>
    </table>

    <h1>{{ $title }}</h1>

    @if ($fieldRows)
        <table class="fields">
            @for ($i = 0; $i < $fieldRows; $i++)
                <tr>
                    @foreach (['left', 'right'] as $side)
                        @if (isset($fields[$side][$i]))
                            <td class="field-label">{{ $fields[$side][$i]['label'] }}:</td>
                            <td class="field-value">{{ $fields[$side][$i]['value'] }}</td>
                        @else
                            <td class="field-label"></td>
                            <td></td>
                        @endif
                        @if ($side === 'left')
                            <td class="field-gap"></td>
                        @endif
                    @endforeach
                </tr>
            @endfor
        </table>
    @endif

    @if ($stacked)
        @foreach ($sections as $section)
            @include('pdf.partials.checklist-section', ['section' => $section, 'wide' => true])
        @endforeach
        @include('pdf.partials.checklist-sign-off')
    @else
        <table class="columns">
            @for ($row = 0; $row < $rows; $row++)
                <tr>
                    <td class="column column-left">
                        @if (isset($left[$row]))
                            @include('pdf.partials.checklist-section', ['section' => $left[$row], 'wide' => false])
                        @elseif ($row === $signaturesRow)
                            @include('pdf.partials.checklist-sign-off')
                        @endif
                    </td>
                    <td class="column column-right">
                        @if (isset($right[$row]))
                            @include('pdf.partials.checklist-section', ['section' => $right[$row], 'wide' => false])
                        @endif
                    </td>
                </tr>
            @endfor
        </table>
    @endif
</body>
</html>
