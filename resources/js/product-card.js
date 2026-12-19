export default function productCard(data) {
    return {
        ...data,
        get previewImage() {
            if (this.selectedVariant) return this.selectedVariant.image || this.cover;
            if (this.variants.length === 1) return this.variants[0].image || this.cover;
            if (!this.optionsReady) return this.cover;
            const matching = this.variants.find(v => v.image && v.options.some(o =>
                o.groupType === 'color' && this.chosen[o.groupId] === o.valueId
            ) && this.matches(v, this.chosen));
            return matching?.image || this.cover;
        },
        chosen: {},
        purchaseIntent: 'buy-now',
        groups: [],
        useGroups: false,
        optionsReady: false,
        prepareOptions() {
            if (this.optionsReady) return;
            this.optionsReady = true;
            const groups = new Map();

            for (const variant of this.variants) {
                for (const option of variant.options) {
                    if (!groups.has(option.groupId)) {
                        groups.set(option.groupId, {
                            id: option.groupId,
                            name: option.groupName,
                            values: new Map(),
                        });
                    }

                    groups.get(option.groupId).values.set(option.valueId, {
                        id: option.valueId,
                        label: option.label,
                        swatch: option.swatch,
                    });
                }
            }

            this.groups = Array.from(groups.values(), group => ({
                id: group.id,
                name: group.name,
                values: Array.from(group.values.values()),
            }));

            const combinations = this.variants.map(variant =>
                variant.options
                    .map(option => `${option.groupId}:${option.valueId}`)
                    .sort()
                    .join('|')
            );

            this.useGroups = this.groups.length > 0
                && this.variants.every(variant =>
                    variant.options.length === this.groups.length
                    && new Set(variant.options.map(option => option.groupId)).size === this.groups.length
                )
                && new Set(combinations).size === this.variants.length;
        },
        variantStyle(variant) {
            return variant.options.find(option => option.swatch)?.swatch || {};
        },
        get selectedVariant() {
            return this.variants.find(variant => variant.id === this.selectedVariantId) ?? null;
        },
        matches(variant, choices) {
            return Object.entries(choices).every(([groupId, valueId]) =>
                variant.options.some(option =>
                    option.groupId === Number(groupId) && option.valueId === valueId
                )
            );
        },
        canPick(groupId, valueId) {
            const choices = { ...this.chosen, [groupId]: valueId };
            return this.variants.some(variant => this.matches(variant, choices));
        },
        pick(groupId, valueId) {
            const choices = { ...this.chosen };

            if (choices[groupId] === valueId) {
                delete choices[groupId];
            } else {
                if (!this.canPick(groupId, valueId)) return;
                choices[groupId] = valueId;
            }

            this.chosen = choices;

            const complete = Object.keys(choices).length === this.groups.length;
            const variant = complete
                ? this.variants.find(item => this.matches(item, choices))
                : null;

            this.selectVariant(variant?.id ?? null);
        },
        selectVariant(id) {
            this.selectedVariantId = this.variants.find(variant => variant.id === id)?.id ?? null;
        },
    };
}
