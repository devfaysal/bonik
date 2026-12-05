@foreach (['lines', 'currency', 'quote', 'compose', 'submission_id'] as $field)
    @if ($errors->has($field))<flux:error :name="$field" :deep="false" />@endif
@endforeach
