<header class="official-header{{ ($printFurniture ?? false) ? ' cdr-print-header' : '' }}" aria-label="Official CDR header">
    <table class="cdr-furniture" role="presentation">
        <tr>
            <td class="header-logo-left">
                @isset($cdrLogos['10thID.png'])
                    <img class="cdr-logo" src="{{ $cdrLogos['10thID.png'] }}" alt="10th Infantry Division emblem">
                @endisset
            </td>
            <td class="header-center">
                <strong class="confidential-badge">C O N F I D E N T I A L</strong>
                <span class="vision-badge">ARMY 2040: WORLD-CLASS, MULTI-MISSION READY, CROSS DOMAIN CAPABLE.</span>
            </td>
            <td class="header-logo-right">
                @isset($cdrLogos['39th.png'])
                    <img class="cdr-logo" src="{{ $cdrLogos['39th.png'] }}" alt="39th Infantry Battalion emblem">
                @endisset
            </td>
        </tr>
    </table>
</header>
