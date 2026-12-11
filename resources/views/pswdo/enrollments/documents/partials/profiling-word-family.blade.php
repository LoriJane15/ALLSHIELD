<table class="inline">
    @if($showInstructions)
        <tr><th colspan="3" style="background:#eee">II.B. To be accomplished by single respondents</th><th colspan="9">{{ $tableHeading }}</th></tr>
    @else
        <tr><th colspan="{{ $family ? 12 : 11 }}">{{ $tableHeading }}</th></tr>
    @endif
    <tr>
        <th colspan="3">NAME</th><th colspan="2">SEX</th>
        @if($family)<th>Rel. (code)</th>@endif
        <th>CIVIL STATUS</th><th>Birth date (MD/Y)</th><th colspan="2">In school</th>
        <th>HIGHEST EDUC. LEVEL COMPLETED</th><th>SOURCE/S OF INCOME (See code)</th>
    </tr>
    <tr><th>First name</th><th>Middle Name</th><th>Last name</th><th>M</th><th>F</th>
        @if($family)<td>&nbsp;</td>@endif
        <td>&nbsp;</td><td>&nbsp;</td><th>Yes</th><th>No</th><td>&nbsp;</td><td>&nbsp;</td>
    </tr>
    @foreach($tableRows as $row)
        <tr>
            @foreach(['first_name','middle_name','last_name'] as $field)<td><b>{{ $row[$field] ?? '' }}</b>&nbsp;</td>@endforeach
            @foreach(['male','female'] as $key)<td class="center">{!! isset($row['sex']) && $row['sex'] === $key ? $mark(true) : '&nbsp;' !!}</td>@endforeach
            @if($family)<td>{{ $row['relation'] ?? '' }}&nbsp;</td>@endif
            <td>{{ $row['civil_status'] ?? '' }}&nbsp;</td><td>{{ $date($row['birthdate'] ?? null) }}&nbsp;</td>
            @foreach(['yes','no'] as $key)<td class="center">{!! isset($row['in_school']) && $row['in_school'] === $key ? $mark(true) : '&nbsp;' !!}</td>@endforeach
            <td>{{ $row['education'] ?? '' }}&nbsp;</td><td>{{ $codeValue($row['income_sources'] ?? '') }}&nbsp;</td>
        </tr>
    @endforeach
</table>
