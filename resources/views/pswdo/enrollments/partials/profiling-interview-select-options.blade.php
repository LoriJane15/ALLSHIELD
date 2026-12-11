<option value=""></option>
@foreach($options as $option)
    <option value="{{ $option }}" @selected($currentValue === $option)>{{ $option }}</option>
@endforeach
@if(is_string($currentValue) && filled($currentValue) && ! in_array($currentValue, $options, true))
    <option value="{{ $currentValue }}" data-pif-saved-option selected>{{ $currentValue }}</option>
@endif
