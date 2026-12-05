@props (['label' => 'Xoá', 'iconOnly' => false])

<x-admin.action-button type="submit" :label="$label" icon="delete" :icon-only="$iconOnly" {{ $attributes }} />
