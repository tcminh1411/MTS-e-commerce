@props (['href', 'iconOnly' => false])

<x-admin.action-button :href="$href" label="Sửa" icon="edit" :icon-only="$iconOnly" {{ $attributes }} />
