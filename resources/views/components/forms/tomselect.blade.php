@props([
'label',
'name',
'options' => [],
'currentvalue' => null,
'required' => false,
'multiple' => false,
'placeholder' => 'Pilih...',
'labelClass' => '',
])

@php
$selected = old($name, $currentvalue);

if ($multiple) {
$selected = is_array($selected) ? $selected : [];
}
@endphp

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>

<style>
    /* Tom Select - Base */
    .ts-wrapper {
        width: 100%;
    }

    .ts-wrapper .ts-control {
        min-height: 38px;
        padding: 6px 16px;
        border-radius: 0.5rem;

        color: #374151;
        background-color: #f9fafb;

        border: 1px solid #d1d5db;
        box-shadow: none;

        font-size: 0.875rem;
        line-height: 1.5rem;
        transition: all 0.2s ease;
    }

    /* Focus */
    .ts-wrapper.focus .ts-control {
        border-color: transparent;
        box-shadow: 0 0 0 2px #3b82f6;
    }

    /* Input */
    .ts-wrapper .ts-control input {
        color: inherit;
        font-size: 0.875rem;
        min-width: 8rem;
    }

    .ts-wrapper.single .ts-control .item:empty,
    .ts-wrapper.single .ts-control .item:has(:empty) {
        display: none;
    }

    /* Placeholder */
    .ts-wrapper .ts-control input::placeholder {
        color: #9ca3af;
    }

    /* Dropdown */
    .ts-dropdown {
        margin-top: 4px;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        overflow: hidden;

        background-color: #ffffff;
        color: #374151;

        box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
    }

    /* Dropdown options */
    .ts-dropdown .option {
        padding: 8px 16px;
        font-size: 0.875rem;
    }

    .ts-dropdown .option.active {
        background-color: #eff6ff;
        color: #1d4ed8;
    }

    .ts-dropdown .option.selected {
        background-color: #dbeafe;
        color: #1d4ed8;
    }

    /* Disabled */
    .ts-wrapper.disabled .ts-control {
        background-color: #e5e7eb;
        cursor: not-allowed;
    }

    .ts-wrapper.single.input-active .ts-control,
    .ts-wrapper.focus .ts-control {
        border-color: #3b82f6;
        background-color: #f9fafb;
        box-shadow: 0 0 0 2px #3b82f6;
    }

    .ts-dropdown {
        z-index: 80;
    }

    /* Dark mode */
    .dark .ts-wrapper .ts-control,
    .dark .ts-wrapper.single.input-active .ts-control,
    .dark .ts-wrapper.focus .ts-control {
        color: #d1d5db;
        background-color: #374151;
        border-color: #4b5563;
    }

    .dark .ts-wrapper .ts-control input {
        color: #d1d5db;
    }

    .dark .ts-dropdown {
        background-color: #374151;
        border-color: #4b5563;
        color: #d1d5db;
    }

    .dark .ts-dropdown .option.active {
        background-color: #1e40af;
        color: #ffffff;
    }

    .dark .ts-dropdown .option.selected {
        background-color: #1e3a8a;
        color: #ffffff;
    }

    /* Multiple select */
    .ts-wrapper.multi .ts-control {
        padding: 4px 8px;
    }

    .ts-wrapper.multi .ts-control>div {
        background-color: #dbeafe;
        color: #1d4ed8;
        border-radius: 0.375rem;
        padding: 2px 8px;
        margin: 2px;
    }

    .dark .ts-wrapper.multi .ts-control>div {
        background-color: #1e40af;
        color: #ffffff;
    }
</style>

@if ($label)
<label for="{{ $name }}"
    class="block ml-1 text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 {{ $labelClass }}">
    {{ $label }}
</label>
@endif

<select
    id="{{ $name }}"
    name="{{ $multiple ? $name . '[]' : $name }}"
    @if ($multiple) multiple @endif
    @if ($required) required @endif
    placeholder="{{ $placeholder }}"
    {{ $attributes->merge([
        'class' => 'tomselect w-full'
    ]) }}>
    @if (!$multiple)
    <option value="">{{ $placeholder }}</option>
    @endif

    @foreach ($options as $value => $optionLabel)
    <option
        value="{{ $value }}"
        @selected(
        $multiple
        ? in_array($value, $selected)
        : (string) $selected===(string) $value
        )>
        {{ trim($optionLabel) }}
    </option>
    @endforeach
</select>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.tomselect').forEach((element) => {
            if (!element.tomselect) {
                new TomSelect(element, {
                    create: false,
                    placeholder: element.getAttribute('placeholder') || 'Pilih...',
                    plugins: element.multiple ? ['remove_button'] : [],
                    allowEmptyOption: true,
                    maxOptions: null,
                    dropdownParent: 'body',
                    render: {
                        option: function(data, escape) {
                            if (!data.value) {
                                return '';
                            }

                            return '<div>' + escape(data.text) + '</div>';
                        },
                        item: function(data, escape) {
                            if (!data.value) {
                                return '<div></div>';
                            }

                            return '<div>' + escape(data.text) + '</div>';
                        },
                    },
                    score: function(search) {
                        const defaultScore = this.getScoreFunction(search);
                        const queryDigits = String(search || '').replace(/\D/g, '');

                        return function(item) {
                            const textScore = defaultScore(item);
                            if (!queryDigits) {
                                return textScore;
                            }

                            const itemDigits = String(item.text || '').replace(/\D/g, '');
                            if (itemDigits.includes(queryDigits)) {
                                return Math.max(textScore, 1);
                            }

                            return textScore;
                        };
                    },
                });
            }
        });
    });
</script>

@error($name)
<span class="text-red-500 text-sm">{{ $message }}</span>
@enderror