@props([
    'label',
    'column',
])

<button type="button"
    data-table-sort-button
    data-column="{{ $column }}"
    data-direction=""
    class="inline-flex items-center gap-1 rounded-md px-1.5 py-1 text-left font-medium text-gray-600 transition hover:bg-orange-100 hover:text-orange-800 focus:outline-none focus:ring-2 focus:ring-orange-300"
    aria-label="Sắp xếp {{ $label }}">
    <span>{{ $label }}</span>
    <span class="inline-flex h-4 w-4 items-center justify-center" aria-hidden="true">
        <svg data-sort-icon="neutral" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4M16 15l-4 4-4-4" />
        </svg>
        <svg data-sort-icon="asc" class="hidden h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19V5m0 0l-5 5m5-5l5 5" />
        </svg>
        <svg data-sort-icon="desc" class="hidden h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m0 0l-5-5m5 5l5-5" />
        </svg>
    </span>
</button>

@once
<script>
(function() {
    document.addEventListener('click', function(event) {
        const button = event.target.closest('[data-table-sort-button]');
        if (!button) return;

        const table = button.closest('table');
        if (!table) return;

        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        const column = Number(button.dataset.column);
        const previousDirection = button.dataset.direction;
        const direction = previousDirection === 'asc' ? 'desc' : 'asc';

        table.querySelectorAll('[data-table-sort-button]').forEach(function(otherButton) {
            otherButton.dataset.direction = '';
            otherButton.classList.remove('bg-orange-100', 'text-orange-800');
            otherButton.setAttribute('aria-sort', 'none');
            otherButton.querySelectorAll('[data-sort-icon]').forEach(function(icon) {
                icon.classList.toggle('hidden', icon.dataset.sortIcon !== 'neutral');
            });
        });

        button.dataset.direction = direction;
        button.classList.add('bg-orange-100', 'text-orange-800');
        button.setAttribute('aria-sort', direction === 'asc' ? 'ascending' : 'descending');
        button.querySelectorAll('[data-sort-icon]').forEach(function(icon) {
            icon.classList.toggle('hidden', icon.dataset.sortIcon !== direction);
        });

        const rows = Array.from(tbody.children).filter(function(row) {
            return row.tagName === 'TR';
        });
        rows.sort(function(left, right) {
            const leftCell = left.children[column];
            const rightCell = right.children[column];
            const getVisibleText = function(cell) {
                if (!cell) return '';
                const clone = cell.cloneNode(true);
                clone.querySelectorAll('.md\\:hidden').forEach(function(label) {
                    label.remove();
                });
                return clone.textContent.trim().replace(/\s+/g, ' ');
            };
            const leftValue = (leftCell?.dataset.sortValue ?? getVisibleText(leftCell)).trim();
            const rightValue = (rightCell?.dataset.sortValue ?? getVisibleText(rightCell)).trim();

            const numericValue = function(value) {
                if (!/^[-+]?[\d.,]+\s*(?:₫|đ|vnd)?$/iu.test(value)) {
                    return null;
                }
                return Number(value.replace(/[^\d.-]/g, ''));
            };
            const leftNumber = numericValue(leftValue);
            const rightNumber = numericValue(rightValue);
            const bothNumbers = leftNumber !== null && rightNumber !== null &&
                Number.isFinite(leftNumber) && Number.isFinite(rightNumber);

            let result;
            if (bothNumbers) {
                result = leftNumber - rightNumber;
            } else {
                result = leftValue.localeCompare(rightValue, 'vi', {
                    numeric: true,
                    sensitivity: 'base'
                });
            }

            return direction === 'asc' ? result : -result;
        });

        rows.forEach(function(row) {
            tbody.appendChild(row);
        });
    });
})();
</script>
@endonce
