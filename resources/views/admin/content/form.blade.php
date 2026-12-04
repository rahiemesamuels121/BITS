<form class="fm-stack" method="post" action="{{ $record ? route('admin.content.update', ['type' => $type, 'record' => $record->id]) : route('admin.content.store', $type) }}">
    @csrf
    @if ($record) @method('PATCH') @endif
    @foreach ($fields as $key => [$label, $inputType])
        @php
            $value = old($key, $record?->$key);
            if ($inputType === 'datetime-local' && $value instanceof DateTimeInterface) {
                $value = $value->format('Y-m-d\TH:i');
            }
        @endphp
        <label>{{ $label }}
            @if ($inputType === 'textarea')
                <textarea name="{{ $key }}" maxlength="10000" rows="4">{{ $value }}</textarea>
            @elseif ($inputType === 'select')
                <select name="{{ $key }}" required><option value="">Choose a category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) $value === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
            @elseif ($inputType === 'checkbox')
                <input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked($value)>
            @else
                <input type="{{ $inputType }}" name="{{ $key }}" value="{{ $value }}" @if($inputType === 'text') maxlength="255" @endif>
            @endif
        </label>
    @endforeach
    <button type="submit" class="admin-button admin-button-primary">{{ $record ? 'Save changes' : 'Create' }}</button>
</form>
