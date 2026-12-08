{{--
    El pie de un campo (DUI-55): su error y su pista, con los ids a los que
    apunta el `aria-describedby` del control (`Support\Campo::describe()`).
    Recibe `$pieza` (un `Campo`) y `$hint`.
--}}
@if ($pieza->error !== null)
    <p id="{{ $pieza->id }}-error" class="mt-1.5 text-xs text-danger">{{ $pieza->error }}</p>
@endif

@if (filled($hint))
    <p id="{{ $pieza->id }}-hint" class="mt-1.5 text-xs text-content-muted">{{ $hint }}</p>
@endif
