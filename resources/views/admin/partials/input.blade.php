@php($inputValue = old($field, $value))
<label for="{{ $field }}">{{ $title }}</label>
<input id="{{ $field }}" name="{{ $field }}" type="{{ $type ?? 'text' }}"
       value="{{ is_scalar($inputValue) ? $inputValue : '' }}"
       @isset($maxlength) maxlength="{{ $maxlength }}" @endisset
       @isset($min) min="{{ $min }}" @endisset
       @isset($step) step="{{ $step }}" @endisset
       @isset($max) max="{{ $max }}" @endisset
       @if ($required ?? false) required @endif>
