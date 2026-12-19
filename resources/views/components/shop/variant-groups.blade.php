@props([
    'columns' => 'auto-rows-fr grid-cols-2 sm:grid-cols-3',
    'buttonSize' => 'h-full min-h-12 w-full text-center',
    'legendWeight' => 'font-medium',
])

<template x-if="useGroups">
    <div class="space-y-4">
        <template x-for="group in groups" :key="group.id">
            <fieldset class="min-w-0">
                <legend class="mb-2 text-sm {{ $legendWeight }} text-gray-800" x-text="group.name"></legend>
                <div class="grid gap-2 {{ $columns }}">
                    <template x-for="value in group.values" :key="value.id">
                        <x-shop.button type="button" variant="secondary" size="sm"
                            x-on:click="pick(group.id, value.id)"
                            x-bind:disabled="!canPick(group.id, value.id)"
                            x-bind:style="value.swatch || {}"
                            x-bind:aria-pressed="chosen[group.id] === value.id"
                            x-bind:class="chosen[group.id] === value.id
                            ? 'border-indigo-600 bg-indigo-50 text-indigo-700'
                            : 'border-gray-300 bg-white text-gray-700'"
                            class="{{ $buttonSize }} min-w-0 [overflow-wrap:anywhere] aria-pressed:ring-2 aria-pressed:ring-indigo-600 aria-pressed:ring-offset-2 border enabled:hover:border-indigo-500 disabled:opacity-40"
                            x-text="value.label"></x-shop.button>
                    </template>
                </div>
            </fieldset>
        </template>
    </div>
</template>
