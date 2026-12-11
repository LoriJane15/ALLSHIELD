@foreach($groups as [$category, $label, $items, $otherField])
    <p>{!! $tick($period.'_skill_categories',$category) !!} {{ $label }}
        @if($otherField && $category === 'other_technical')<span class="line">{{ $value($otherField) ?: '________________' }}</span>@endif
    </p>
    @foreach(array_chunk($items,2,true) as $options)
        <p class="indent">{{ $choiceLine($options, fn ($key) => $tick($period.'_skills',$key)) }}</p>
    @endforeach
    @if($otherField && $category !== 'other_technical')
        <p class="indent">Others, please specify: <span class="line">{{ $value($otherField) ?: '________________' }}</span></p>
    @endif
@endforeach
