/**
 * Sortable item — `x-data="sortableItem"` (<x-data-display.sortable-item>).
 *
 * Dragging is Livewire's wire:sort; this adds the keyboard way: ↑ / ↓ on
 * the handle (or the move buttons) call the same component method with
 * the new position — method(item, position), as wire:sort does. The
 * component announces the result and puts focus back on the moved item
 * (ReordersItems::moved()).
 */
export default () => ({
    move(step) {
        const { method, item, position, count } = this.$root.dataset;
        const target = Number(position) + step;
        if (target < 0 || target >= Number(count)) return;

        this.$wire.call(method, item, target);
    },

    up() {
        this.move(-1);
    },

    down() {
        this.move(1);
    },

    handleKeydown(event) {
        if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
            event.preventDefault();
            this.move(event.key === 'ArrowUp' ? -1 : 1);
        }
    },
});
