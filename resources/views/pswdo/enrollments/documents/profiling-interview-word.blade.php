@php
    $mark = static fn (bool $on): string => '<span style="font-family:DejaVu Sans">'.($on ? '☒' : '☐').'</span>';
    $pick = fn (string $field, string $key): string => $mark($selected($field, $key));
    $tick = fn (string $field, string $key): string => $mark($checked($field, $key));
    $choiceLine = static function (array $options, callable $markOption): \Illuminate\Support\HtmlString {
        $items = [];
        foreach ($options as $key => $label) {
            $items[] = $markOption($key).' '.e($label);
        }
        return new \Illuminate\Support\HtmlString(implode(' &nbsp; ', $items));
    };
    $tenureRows = [
        ['Residential Lot', 'residential_lot_tenures', [['fully_owned', 'ancestral_domain'], ['tenanted', 'cadt'], ['lease_rented', 'rent_free']]],
        ['Agricultural Land', 'agricultural_land_tenures', [['fully_owned', 'ancestral_domain'], ['rent_free', 'cadt'], ['tenanted', 'lease_rented']]],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Profiling Interview Form</title>
<style>
    body, table, th, td, p { font-family: Arial, sans-serif; font-size: 11pt; line-height: 1.15; color: #000; }
    p { margin: 0 0 2pt; }
    h1, h2 { font-family: Arial, sans-serif; text-align: center; font-size: 13pt; line-height: 1.15; margin: 8pt 0 4pt; page-break-after: avoid; }
    table { border-collapse: collapse; width: 100%; table-layout: fixed; margin: 0; }
    th, td { border: .6pt solid #000; padding: 1pt 2pt; vertical-align: top; }
    th { font-weight: bold; }
    .plain td { border: 0; }
    .center { text-align: center; }
    .line { text-decoration: underline; }
    .inline th, .inline td { padding: 0 2pt; }
    .letter p { margin-bottom: 8pt; }
    .indent { margin-left: 21pt; }
</style>
</head>
<body>
<h1>PROFILING INTERVIEW FORM (45 minutes)</h1>
<p class="center"><b>As of</b> <span class="line">{{ $date($value('as_of_date')) ?: '______________________' }}</span></p>
<br>
<table class="plain">
    <tr><td style="width:30%"><b>Name of Interviewer:</b></td><td colspan="3" style="border-bottom:.6pt solid"><b>{{ $value('interviewer_name') }}</b></td></tr>
    <tr><td></td><td colspan="3" class="center">(Last Name, First Name, Middle Name)</td></tr>
    <tr><td><b>Office and Designation:</b></td><td colspan="3" style="border-bottom:.6pt solid"><b>{{ $value('interviewer_office_designation') }}</b></td></tr>
    <tr><td colspan="2"><b>Date of Interview:</b></td><td colspan="2"><b>Date of Submission:</b></td></tr>
    <tr><td colspan="2"><span class="line">{{ $date($value('interview_date')) ?: '_________________________' }}</span></td><td colspan="2"><span class="line">{{ $date($value('submission_date')) ?: '_________________________' }}</span></td></tr>
    <tr><td colspan="2">(MM/DD/YY)</td><td colspan="2">(MM/DD/YY)</td></tr>
</table>
<table class="letter">
    <tr><td style="padding:9pt">
        <p>This profiling interview is being conducted by the <span class="line">{{ $value('conducting_entity') ?: '_________________________' }}</span> to determine the medium- and long-term needs of Former Rebels (FRs) and Former Violent Extremists (FVEs) as a requirement of reintegration assistance.</p>
        <p>You will be asked to answer several questions. These will include details about yourself and your family. Your participation in this interview is voluntary. Should you decide to participate in this interview, please know that you have the right to withdraw at any time during its conduct. Please feel free to ask questions before and during the interview. At the end of this interview, you will be asked to validate and confirm your responses to the questions. All information obtained will be kept strictly confidential.</p>
        <p>Thank you.</p>
    </td></tr>
    <tr><td style="padding:8pt">
        <p>I, the undersigned, have been briefed properly by the interviewer as regards to the nature and purpose of this profiling interview. I give my full consent to participate in this activity.</p>
        <p class="center">____________________________ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; __________________</p>
        <p class="center">Signature over Complete Name &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Date</p>
    </td></tr>
</table>
<p><b>Name Encoder:</b> <span class="line">{{ $value('encoder_name') ?: '_________________________' }}</span></p>
<p><b>Office and Designation:</b> <span class="line">{{ $value('encoder_office_designation') ?: '_________________________' }}</span></p>
<p><b>Date Encoded:</b> <span class="line">{{ $date($value('date_encoded')) ?: '__________________' }}</span></p>

<h2>PART I: PROFILE OF DEPENDENTS (20 minutes)</h2>
<table class="inline">
    <tr><th style="width:12%">1. Full Name:</th><td>Last Name: <b>{{ $value('respondent_last_name') }}</b></td><td>First Name: <b>{{ $value('respondent_first_name') }}</b></td><td>Middle Name: <b>{{ $value('respondent_middle_name') }}</b></td></tr>
    <tr><th style="background:#eee">II.A. To be accomplished by respondents with spouse/partner</th><th colspan="3">2. PARTNER</th></tr>
</table>
<table class="inline">
    <tr><th colspan="3">NAME</th><th colspan="2">SEX</th><th>Birth date (MD/Y)</th><th>HIGHEST EDUC. LEVEL COMPLETED</th><th>SOURCE/S OF INCOME (See code below)</th></tr>
    <tr><th>First name</th><th>Middle Name</th><th>Last name</th><th>M</th><th>F</th><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr>
    <tr>
        @foreach(['first_name','middle_name','last_name'] as $name)<td><b>{{ $value('partner_'.$name) }}</b>&nbsp;</td>@endforeach
        @foreach(['male','female'] as $sex)<td class="center">{!! $pick('partner_sex',$sex) !!}</td>@endforeach
        <td>{{ $date($value('partner_birthdate')) }}&nbsp;</td><td>{{ $value('partner_education') }}&nbsp;</td><td>{{ $codeValue($value('partner_income_sources')) }}&nbsp;</td>
    </tr>
</table>
@foreach([['CHILDREN', $childrenRows, false, 'total_children', 'TOTAL NUMBER OF CHILDREN'], ['3. OTHER MEMBERS OF THE FAMILY', $familyRows, true, 'total_family_members', 'TOTAL NUMBER OF FAMILY MEMBERS']] as [$heading, $rows, $family, $total, $totalLabel])
    @include('pswdo.enrollments.documents.partials.profiling-word-family', ['tableHeading' => $heading, 'family' => $family, 'tableRows' => array_pad(array_slice($rows, 0, 5), 5, []), 'showInstructions' => $family])
    <table class="inline"><tr><td><b><i>{{ $totalLabel }}:</i></b> <span class="line">{{ $value($total) !== '' && $value($total) !== null ? $value($total) : '_________________' }}</span></td></tr></table>
@endforeach
<table class="inline">
    <tr><th style="width:21%;background:#eee">II.C Total monthly household income</th><td rowspan="2">
        @foreach(array_chunk($incomeBands, 4, true)[0] as $key => $label)
            @php($otherBand = array_slice($incomeBands, $loop->index + 4, 1, true))
            <p>{!! $pick('monthly_household_income_band', $key) !!} {{ $label }} &nbsp;&nbsp;
            @foreach($otherBand as $otherKey => $otherLabel){!! $pick('monthly_household_income_band', $otherKey) !!} {{ $otherLabel }}@endforeach</p>
        @endforeach
    </td></tr>
    <tr><th>4. What is your average total monthly income? {{ $value('average_monthly_income') }}</th></tr>
</table>
<table class="inline">
    <tr><th colspan="2" style="background:#eee">CODES</th></tr>
    <tr><td style="width:50%"><b>I. Source of income</b><br>@foreach($incomeCodes as $code => $label)({{ $code }}) {{ $label }}@unless($loop->last)<br>@endunless @endforeach</td>
        <td><b>II. RELATION</b><br>@foreach($relationCodes as $code => $label)({{ $code }}) {{ $label }}@unless($loop->last)<br>@endunless @endforeach</td></tr>
</table>
<h2>PART II: NEEDS AND VULNERABILITIES (10 minutes)</h2>
<table class="inline">
    <tr><th style="width:22%">5. Does your family have problems with:</th><td style="width:26%" class="center">EyeSight</td>
        <td style="width:33%">{!! $pick('eyesight_problem','yes') !!} Yes &nbsp; if yes please specify: <span class="line">{{ $value('eyesight_problem_details') ?: '________' }}</span><br>{!! $pick('eyesight_problem','no') !!} No</td>
        <td>How many members?<br>{{ $value('eyesight_problem_count') ?? '______' }}</td></tr>
</table>

<table class="inline">
    @foreach(['hearing_problem'=>'Hearing','speech_problem'=>'Speech','physical_disability'=>'Physical Disabilities','other_health_concern'=>'Other illness / Health Concern'] as $field=>$label)
        <tr>@if($loop->first)<td rowspan="4" style="width:22%">&nbsp;</td>@endif<td style="width:26%" class="center">{{ $label }}</td>
        <td style="width:33%">{!! $pick($field,'yes') !!} Yes &nbsp; if yes please<br>specify: <span class="line">{{ $value($field.'_details') ?: '________' }}</span><br>{!! $pick($field,'no') !!} No</td>
        <td colspan="2">How many members?<br>{{ $value($field.'_count') ?? '______' }}</td></tr>
    @endforeach
    <tr><th rowspan="7">6. Are you or your family members a member of any of the following?</th><th>SOCIAL PROTECTION</th><th>YES<br>If yes, who?</th><th>NO</th><th>I DON'T KNOW</th></tr>
    @foreach(['sss'=>'SSS','gsis'=>'GSIS','philhealth'=>'PHILHEALTH','pagibig'=>'PAG-IBIG','4ps'=>"DSWD 4P's",'other'=>'Other programs:'] as $program=>$label)
        @php($field = 'social_protection_'.$program)
        <tr><td class="center">{{ $label }} @if($program === 'other'){{ $value('social_protection_other_name') }}@endif</td>
            <td>{!! $pick($field,'yes') !!} {{ $value($field.'_who') }}</td>
            <td class="center">{!! $pick($field,'no') !!}</td><td class="center">{!! $pick($field,'dont_know') !!}</td></tr>
    @endforeach
</table>
<table class="inline">
    <tr><th colspan="6">7. Please check if you or any of your family members hold any of the following government identification cards:</th></tr>
    <tr><th colspan="2">Identification Card</th><th>If Yes, is it valid or expired?</th><th colspan="2">Identification Card</th><th>If Yes, is it valid or expired?</th></tr>
    @foreach(array_slice($governmentIds, 0, 7, true) as $left => $leftLabel)
        @php($right = ['owwa', null, 'ncwdp', 'sss', 'gsis', 'philhealth', 'others'][$loop->index])
        <tr>
            @foreach([$left, $right] as $id)
                @if($id === null)<td colspan="3">&nbsp;</td>@else
                    <td>{{ $governmentIds[$id] }} @if($id === 'others'){{ $value('other_government_id_name') }}@endif</td>
                    <td>{!! $pick("government_ids.{$id}.held",'yes') !!} Yes<br>{!! $pick("government_ids.{$id}.held",'no') !!} No</td>
                    <td>{!! $pick("government_ids.{$id}.validity",'valid') !!} Valid<br>{!! $pick("government_ids.{$id}.validity",'expired') !!} Expired</td>
                @endif
            @endforeach
        </tr>
    @endforeach
    <tr><td colspan="6"><b>Valid</b> – useable or was used recently &nbsp; | &nbsp; <b>Expired</b> – not useable and needs issuance/replacement</td></tr>
    <tr><td colspan="6"><b>8. Do you have a birth certificate?</b> {{ $choiceLine($choices['yes_no_unknown'], fn ($key) => $pick('has_birth_certificate',$key)) }}</td></tr>
    <tr><td colspan="6"><b>9. To your knowledge, do you have any legal cases while you were still in the movement?</b><br>{{ $choiceLine($choices['yes_no_unknown_unsure'], fn ($key) => $pick('has_legal_cases',$key)) }}</td></tr>
</table>
<h2>PART III: CAPABILITIES AND RESOURCES (10 minutes)</h2>
<table class="inline"><tr><th style="width:27%">11. Highest Educational Attainment</th>
    @foreach([['did_not_enter_school','elementary_level','high_school_level','college_level','post_graduate','als'], ['preschool','elementary_graduate','high_school_graduate','college_graduate','vocational']] as $column)
        <td>@foreach($column as $key)<p>{!! $pick('highest_education',$key) !!} {{ $educationChoices[$key] }} @if(in_array($key,['elementary_level','high_school_level','college_level'],true)) ({{ $key === 'elementary_level' ? 'Gr.' : 'Yr.' }} {{ $value($key.'_year') ?: '_______' }})@endif</p>@endforeach</td>
    @endforeach
</tr></table>

<table class="inline">
    <tr><th rowspan="2" style="width:27%">12. Source of Living or Income</th>
    @foreach(['prior'=>'a. Prior to joining the movement, what was your main source of income?', 'current'=>'b. What is your current main source of income?'] as $period => $heading)
        @unless($loop->first)<tr>@endunless
        <td><p><b>{{ $heading }}</b></p>
            <p>{!! $pick($period.'_income_type','wage_earner') !!} {{ $period === 'current' ? 'Regular Wage Earner' : 'Wage Earner' }}</p>
            @foreach(array_chunk($wageSources,2,true) as $items)<p class="indent">{{ $choiceLine($items, fn ($key) => $tick($period.'_wage_sources',$key)) }}</p>@endforeach
            <p class="indent"><span class="line">{{ $value($period.'_wage_other') ?: '________________' }}</span></p>
            <p>{!! $pick($period.'_income_type','self_employed') !!} Self-employed</p>
            @foreach(array_chunk($selfEmployedSources,2,true) as $items)
                <p class="indent">{{ $choiceLine($items, fn ($key) => $tick($period.'_self_employed_sources',$key)) }} @if($loop->last)<span class="line">{{ $value($period.'_self_employed_other') ?: '________________' }}</span>@endif</p>
            @endforeach
            <p>{!! $pick($period.'_income_type','others') !!} Others, please specify: <span class="line">{{ $value($period.'_income_other') ?: '________________________' }}</span></p>
        </td></tr>
    @endforeach
    <tr><th>13. What are your current technical skills? (Check all that applies)</th>
        <td>@include('pswdo.enrollments.documents.partials.profiling-word-skills', ['groups' => array_slice($currentGroups,0,8), 'period' => 'current'])</td>
    </tr>
</table>

<table class="inline">
    <tr><td style="width:27%">&nbsp;</td><td>@include('pswdo.enrollments.documents.partials.profiling-word-skills', ['groups' => array_slice($currentGroups,8), 'period' => 'current'])</td></tr>
    <tr><th>13b. What technical skills would you and your family members want to learn? (Check all that applies)</th>
        <td>@include('pswdo.enrollments.documents.partials.profiling-word-skills', ['groups' => $desiredGroups, 'period' => 'desired'])</td></tr>
    <tr><th colspan="2">14. What kind of ownership do you hold?</th></tr>
    <tr><th rowspan="2">House</th><td>
        @foreach(array_chunk($choices['house_tenures'],2,true) as $items)
            <p>{{ $choiceLine($items, fn ($key) => $tick('house_tenures',$key)) }}</p>
        @endforeach
        <p>Specify: <span class="line">{{ $value('house_rent_free_owner_details') ?: '_____________' }}</span> {{ $value('house_tenure_other') }}</p>
    </td></tr>
    <tr><td><p><b>Materials:</b></p>
        @foreach([['concrete','light_materials'],['semi_concrete','typhoon_resistant']] as $keys)
            <p>{{ $choiceLine(array_intersect_key($choices['house_materials'], array_flip($keys)), fn ($key) => $tick('house_materials',$key)) }}</p>
        @endforeach
    </td></tr>
    @foreach($tenureRows as [$label,$field,$rows])
        @php($options = $choices[$field === 'residential_lot_tenures' ? 'residential_tenures' : 'agricultural_tenures'])
        <tr><th>{{ $label }}</th><td>
            @foreach($rows as $keys)<p>{{ $choiceLine(array_intersect_key($options,array_flip($keys)), fn ($key) => $tick($field,$key)) }}</p>@endforeach
            @if($field === 'residential_lot_tenures')<p>{!! $tick($field,'others') !!} Other Forms of Tenure, please specify: <span class="line">{{ $value('residential_lot_other') ?: '________________' }}</span></p>@endif
        </td></tr>
    @endforeach
</table>

<table class="inline">
    <tr><td style="width:27%">&nbsp;</td><td>
        <p>{!! $tick('agricultural_land_tenures','clt_cloa') !!} Held under Certificate of Land Transfer (CLT) or Certificate of Land Ownership (CLOA)</p>
        <p>{!! $tick('agricultural_land_tenures','others') !!} Other Forms of Tenure, please specify: <span class="line">{{ $value('agricultural_land_other') ?: '________________' }}</span></p>
    </td></tr>
</table>
<h2>PART IV: SOCIO POLITICAL PARTICIPATION (5 minutes)</h2>
<table class="inline">
    <tr><td>
        <p><b>15. Were you a member of any community based organization prior to joining the movement?</b></p>
        <p>{!! $pick('prior_organization_member','yes') !!} Yes. If yes, please specify type of organization</p>
        @foreach($choices['prior_organizations'] as $key => $label)
            @php($detail = ['cooperative'=>'prior_cooperative_details','workers_union'=>'prior_workers_union_details','barangay_committee'=>'prior_barangay_group_details','ngo_po'=>'prior_ngo_details','others'=>'prior_organization_other'][$key] ?? null)
            <p>{!! $tick('prior_organization_types',$key) !!} {{ $label }} @if($detail)<span class="line">{{ $value($detail) ?: '________________' }}</span>@endif</p>
        @endforeach
        <p>{!! $pick('prior_organization_member','no') !!} No</p>
    </td></tr>
    <tr><td>
        <p><b>16. Are you currently a member of any community based organization?</b></p>
        <p>{!! $pick('current_organization_member','yes') !!} Yes. If yes, please specify type of organization</p>
        @foreach($choices['current_organizations'] as $key => $label)
            <p>{!! $tick('current_organization_types',$key) !!} {{ $label }} @if($key==='others')<span class="line">{{ $value('current_organization_other') ?: '________________' }}</span>@endif</p>
        @endforeach
        <p>{!! $pick('current_organization_member','no') !!} No. Do you have plans of joining later?</p>
        @foreach(['yes'=>['Yes. If yes, please specify','planned_organization'],'no'=>['No. Why?','no_join_reason'],'not_sure'=>['Not Sure. Why?','not_sure_join_reason']] as $key => [$label,$field])
            <p>{!! $pick('plans_join_organization',$key) !!} {{ $label }} <span class="line">{{ $value($field) ?: '________________' }}</span></p>
        @endforeach
    </td></tr>
    @foreach(['registered_voter'=>'17. Are you a registered voter?', 'plans_to_vote'=>'18. Are you going to vote this coming election?', 'plans_to_run_for_office'=>'19. Do you plan to run in any elective position?'] as $field => $label)
        <tr><td><b>{{ $label }}</b> {{ $choiceLine($choices['yes_no_unsure'], fn ($key) => $pick($field,$key)) }}</td></tr>
    @endforeach
</table>
<br>
<table class="letter"><tr><td style="padding:8pt">
    <p>I, the undersigned, have verified and confirmed the contents of this profiling interview. Any information provided in this interview is true and correct. Any misrepresentation on my part shall be sufficient ground for denial of provision of DILG-administered Package of Assistance.</p>
    <p>____________________________ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ____________________</p>
    <p>Signature over Complete Name</p>
</td></tr></table>
@if(count($childrenRows) > 5 || count($familyRows) > 5)
    <h2>PROFILING INTERVIEW FORM — CONTINUATION</h2>
    @if(count($childrenRows) > 5)
        @include('pswdo.enrollments.documents.partials.profiling-word-family', ['tableHeading'=>'CHILDREN (continued)', 'family'=>false, 'tableRows'=>array_slice($childrenRows,5), 'showInstructions'=>false])
    @endif
    @if(count($familyRows) > 5)
        @include('pswdo.enrollments.documents.partials.profiling-word-family', ['tableHeading'=>'OTHER MEMBERS OF THE FAMILY (continued)', 'family'=>true, 'tableRows'=>array_slice($familyRows,5), 'showInstructions'=>false])
    @endif
@endif
</body>
</html>
