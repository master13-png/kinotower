<div class="film-poster">
    <span>Нет постера</span>
    @if ($film->link_img && preg_match('~^https?://~i', $film->link_img))
        <img src="{{ $film->link_img }}" alt="Постер фильма «{{ $film->name }}»"
             loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" referrerpolicy="no-referrer">
    @endif
</div>
