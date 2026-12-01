export function createDistrictCombobox({
    groups = {},
    initial = '',
    placeholder = 'Select district',
    searchPlaceholder = 'Search district…',
    emptyText = 'No district matched',
} = {}) {
    return {
        open: false,
        query: '',
        selected: initial || '',
        groups,
        placeholder,
        searchPlaceholder,
        emptyText,
        highlight: -1,

        get flat() {
            return Object.entries(this.groups).flatMap(([group, items]) =>
                (items || []).map((label) => ({ group, label })),
            );
        },

        get filtered() {
            const q = this.query.trim().toLowerCase();
            if (!q) {
                return this.flat;
            }

            return this.flat.filter(
                (item) => item.label.toLowerCase().includes(q) || item.group.toLowerCase().includes(q),
            );
        },

        get groupedFiltered() {
            const map = {};
            for (const item of this.filtered) {
                if (!map[item.group]) {
                    map[item.group] = [];
                }
                map[item.group].push(item.label);
            }

            return map;
        },

        openPanel() {
            this.open = true;
            this.query = '';
            this.highlight = -1;
            this.$nextTick(() => {
                this.$refs.search?.focus();
            });
        },

        closePanel() {
            this.open = false;
            this.query = '';
            this.highlight = -1;
        },

        toggle() {
            if (this.open) {
                this.closePanel();
            } else {
                this.openPanel();
            }
        },

        select(label) {
            this.selected = label;
            this.closePanel();
        },

        clearSelection(event) {
            event?.stopPropagation();
            this.selected = '';
            this.query = '';
            this.highlight = -1;
        },

        onKeydown(event) {
            const items = this.filtered;
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (!this.open) {
                    this.openPanel();
                    return;
                }
                this.highlight = Math.min(this.highlight + 1, Math.max(items.length - 1, 0));
                this.scrollHighlighted();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.highlight = Math.max(this.highlight - 1, 0);
                this.scrollHighlighted();
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (this.highlight >= 0 && items[this.highlight]) {
                    this.select(items[this.highlight].label);
                } else if (items.length === 1) {
                    this.select(items[0].label);
                }
            } else if (event.key === 'Escape') {
                event.preventDefault();
                this.closePanel();
            }
        },

        isHighlighted(label) {
            const item = this.filtered[this.highlight];

            return item?.label === label;
        },

        setHighlightByLabel(label) {
            this.highlight = this.filtered.findIndex((item) => item.label === label);
        },

        scrollHighlighted() {
            this.$nextTick(() => {
                const el = this.$refs.list?.querySelector('[data-active="true"]');
                el?.scrollIntoView({ block: 'nearest' });
            });
        },
    };
}
