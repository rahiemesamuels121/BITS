<dl class="travel-review-fields">
    @foreach ($reviewFields as $fieldKey => $definition)
        @php
            $value = $answers[strtolower(($reviewPrefix ?? '').$fieldKey)] ?? null;
            $inputType = $definition[1] ?? 'text';
            if (in_array($inputType, ['radio', 'select'], true) && is_array($definition[2] ?? null) && $value !== null) {
                $value = $definition[2][$value] ?? $value;
            }
            if (is_bool($value)) {
                $value = $value ? 'Yes' : 'No';
            } elseif (is_array($value)) {
                $value = implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $value));
            }
        @endphp
        <div @class(['travel-review-field', 'travel-review-field-wide' => $inputType === 'textarea'])><dt>{{ $definition[0] }}</dt><dd>{{ $value === null || $value === '' ? 'Not provided' : $value }}</dd></div>
    @endforeach
</dl>
