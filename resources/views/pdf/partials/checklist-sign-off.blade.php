{{-- The legend and the two signature blocks. An empty name or position leaves its line blank. --}}
<div class="sign-off">
    <div class="legend">
        <div class="legend-title">LEGEND:</div>
        <table>
            @foreach ($legend as $entry)
                <tr>
                    <td class="legend-symbol">{{ $entry['symbol'] }}</td>
                    <td>{{ $entry['label'] }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    <table class="signatures">
        <tr>
            <td class="signer role">CONDUCTED BY:</td>
            <td class="signer-gap"></td>
            <td class="signer role">VERIFIED BY:</td>
        </tr>
        <tr>
            <td class="signer line">{{ $conductedBy['name'] }}</td>
            <td class="signer-gap"></td>
            <td class="signer line">{{ $verifiedBy['name'] }}</td>
        </tr>
        <tr>
            <td class="signer caption">Signature over PRINTED NAME</td>
            <td class="signer-gap"></td>
            <td class="signer caption">Signature over PRINTED NAME</td>
        </tr>
        <tr>
            <td class="signer line">{{ $conductedBy['position'] }}</td>
            <td class="signer-gap"></td>
            <td class="signer line">{{ $verifiedBy['position'] }}</td>
        </tr>
        <tr>
            <td class="signer caption">Position</td>
            <td class="signer-gap"></td>
            <td class="signer caption">Position</td>
        </tr>
    </table>
</div>
