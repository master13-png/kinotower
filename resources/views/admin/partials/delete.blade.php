<form method="POST" action="{{ $action }}" class="inline-form" data-confirm-delete>
    @csrf
    @method('DELETE')
    <button class="button" type="submit">{{ $label }}</button>
</form>
