@if (is_scalar(request()->query('sort')) && request()->filled('sort'))
    <input type="hidden" name="sort" value="{{ request()->query('sort') }}">
    <input type="hidden" name="direction" value="{{ request()->query('direction') === 'asc' ? 'asc' : 'desc' }}">
@endif
