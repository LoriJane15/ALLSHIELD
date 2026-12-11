@php($fieldsByKey = array_column($fields, null, 'key'))

<fieldset class="border rounded p-3 mb-4">
    <legend class="w-auto px-2 mb-0 h6 font-weight-bold">Inspection details</legend>
    <div class="row">
        @foreach(['date', 'time'] as $key)
            <div class="col-12 col-md-6">
                @include('ib39.fea.partials.draft-inputs', ['fields' => [$fieldsByKey[$key]]])
            </div>
        @endforeach
    </div>
    @include('ib39.fea.partials.draft-inputs', ['fields' => [$fieldsByKey['fr_name']]])
</fieldset>

<fieldset class="border rounded p-3 mb-4">
    <legend class="w-auto px-2 mb-0 h6 font-weight-bold">Item identification</legend>
    <div class="row">
        @foreach(['kind', 'caliber', 'make', 'serial_number'] as $key)
            <div class="col-12 col-md-6">
                @include('ib39.fea.partials.draft-inputs', ['fields' => [$fieldsByKey[$key]]])
            </div>
        @endforeach
    </div>
</fieldset>

<fieldset class="border rounded p-3 mb-4">
    <legend class="w-auto px-2 mb-0 h6 font-weight-bold">Inspection findings</legend>
    @include('ib39.fea.partials.draft-inputs', ['fields' => [$fieldsByKey['parts'], $fieldsByKey['condition'], $fieldsByKey['remarks']]])
</fieldset>

<fieldset class="border rounded p-3 mb-4">
    <legend class="w-auto px-2 mb-0 h6 font-weight-bold">Signatories</legend>
    <div class="row">
        @foreach(['inspector_printed_name', 'commanding_officer_printed_name'] as $key)
            <div class="col-12 col-md-6">
                @include('ib39.fea.partials.draft-inputs', ['fields' => [$fieldsByKey[$key]]])
            </div>
        @endforeach
    </div>
</fieldset>
