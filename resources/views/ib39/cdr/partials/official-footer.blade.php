<footer class="official-footer{{ ($printFurniture ?? false) ? ' cdr-print-footer' : '' }}" aria-label="Official CDR footer">
    <table class="cdr-furniture" role="presentation">
        <tr>
            <td class="footer-left">
                @isset($cdrLogos['Footer1.png'])
                    <img class="cdr-logo" src="{{ $cdrLogos['Footer1.png'] }}" alt="Performance Governance System and accreditation marks">
                @endisset
            </td>
            <td class="footer-center">
                <strong class="confidential-badge-footer">C O N F I D E N T I A L</strong>
                <span class="motto-text">Honor. Patriotism. Duty</span>
            </td>
            <td class="footer-right">
                @isset($cdrLogos['atr.jpg'])
                    <img class="cdr-logo" src="{{ $cdrLogos['atr.jpg'] }}" alt="Army Transformation Roadmap 2040">
                @endisset
            </td>
        </tr>
    </table>
</footer>
