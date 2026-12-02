<div class="gpa-field-grid">
    @foreach ($fields as $key => $field)
        @php
            $label = $field[0];
            $type = $field[1] ?? 'text';
            $name = ($prefix ?? '').$key;
            $options = $field[2] ?? null;
        @endphp
        @if ($type === 'radio')
            <div class="gpa-field" role="group" aria-labelledby="{{ $name }}-label">
                <span id="{{ $name }}-label">{{ $label }}</span>
                <div class="gpa-actions">
                    @foreach ($options as $value => $option)
                        <label><input type="radio" name="{{ $name }}" value="{{ $value }}"> {{ $option }}</label>
                    @endforeach
                </div>
            </div>
        @else
            <label @class(['gpa-field', 'gpa-span' => in_array($key, ['ParticipationSummary', 'Address'], true)])>
                {{ $label }}
                @if ($type === 'select')
                    <select name="{{ $name }}">
                        <option value="">{{ $field[3] }}</option>
                        @foreach ($options as $value => $option)
                            <option value="{{ $value }}">{{ $option }}</option>
                        @endforeach
                    </select>
                @elseif ($type === 'textarea')
                    <textarea name="{{ $name }}" rows="{{ $key === 'ParticipationSummary' ? 4 : 2 }}" @if($options) autocomplete="{{ $options }}" @endif></textarea>
                @else
                    <input name="{{ $name }}" type="{{ $type }}" @if($options) autocomplete="{{ $options }}" @endif
                        @if ($type === 'number') min="0" max="2147483647" step="1" @endif
                        @if (in_array($key, ['PassportNumber', 'Ssn'], true)) spellcheck="false" @endif>
                @endif
                @if ($key === 'DateOfBirth')
                    <small>PDF format: day / month / year</small>
                @endif
            </label>
        @endif
    @endforeach
</div>
