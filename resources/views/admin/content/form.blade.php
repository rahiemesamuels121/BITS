<form class="fm-stack content-editor-form" method="post" enctype="multipart/form-data" action="{{ $record ? route('admin.content.update', ['type' => $type, 'record' => $record->id]) : route('admin.content.store', $type) }}">
    @csrf
    @if ($record) @method('PATCH') @endif
    <div class="content-editor-grid">
        @foreach ($fields as $key => [$label, $inputType])
            @php
                $value = $inputType === 'image' ? null : old($key, $record?->$key);
                if ($inputType === 'datetime-local' && $value instanceof DateTimeInterface) {
                    $value = $value->format('Y-m-d\TH:i');
                }
            @endphp
            <label @class(['content-editor-field', 'content-editor-wide' => in_array($inputType, ['textarea', 'image'], true) || in_array($key, ['name', 'title', 'username', 'hyperlink', 'is_published'], true), 'content-editor-checkbox' => $inputType === 'checkbox'])>
                <span>{{ $label }}</span>
                @if ($inputType === 'textarea')
                    <textarea name="{{ $key }}" maxlength="10000" rows="4">{{ $value }}</textarea>
                @elseif ($inputType === 'image')
                    @if ($record?->imageUrl())<img class="content-editor-image-preview" src="{{ $record->imageUrl() }}" alt="{{ $record->image_alt ?: $record->title }}" width="480" height="270">@endif
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" @error('image') aria-invalid="true" @enderror>
                    <small>JPG, PNG or WebP · Up to 5 MB · Maximum 6,000 × 6,000 pixels. Leave empty to keep the current image.</small>
                @elseif ($inputType === 'select')
                    <select name="{{ $key }}" required><option value="">Choose a category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) $value === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
                @elseif ($inputType === 'duration-unit')
                    <select name="{{ $key }}" required>@foreach (['days' => 'Days', 'weeks' => 'Weeks', 'months' => 'Months'] as $unit => $unitLabel)<option value="{{ $unit }}" @selected(($value ?? 'days') === $unit)>{{ $unitLabel }}</option>@endforeach</select>
                @elseif ($inputType === 'checkbox')
                    <input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked($value)>
                @else
                    <input type="{{ $inputType }}" name="{{ $key }}" value="{{ $value }}" @if($inputType === 'text') maxlength="255" @endif @if($inputType === 'number') min="1" max="65535" step="1" required @endif @if($key === 'starts_at') required @endif>
                @endif
                @error($key)<span class="content-editor-error" role="alert">{{ $message }}</span>@enderror
            </label>
        @endforeach
        @if ($type === 'articles' && $record?->image_path)
            <label class="content-editor-field content-editor-wide content-editor-checkbox"><span>Remove the current image (leave the upload empty)</span><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))></label>
            @error('remove_image')<span class="content-editor-error" role="alert">{{ $message }}</span>@enderror
        @endif
    </div>
    <div class="fm-create-actions">
        @if ($record)<a class="admin-button" href="{{ route('admin.content.index', $type) }}">Cancel</a>@endif
        <button type="submit" class="admin-button admin-button-primary">{{ $record ? 'Save changes' : 'Create '.match ($type) { 'programmes' => 'programme', 'services' => 'service', 'articles' => 'article', 'testimonials' => 'testimonial' } }}</button>
    </div>
</form>
