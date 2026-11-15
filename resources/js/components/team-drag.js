import Sortable, { Swap } from 'sortablejs';

Sortable.mount(new Swap());

/**
 * Two team columns; dragging a player onto a player of the other team swaps
 * them (teams stay 2 v 2). Works with mouse and touch. The new team A is sent
 * to Livewire via `method(ids)`.
 */
export default ({ method = 'setTeamA' } = {}) => ({
    sortables: [],

    init() {
        this.$nextTick(() => this.mountLists());
    },

    mountLists() {
        this.sortables.forEach((s) => s.destroy());
        this.sortables = [...this.$el.querySelectorAll('[data-team-list]')].map((list) =>
            Sortable.create(list, {
                group: 'teams',
                swap: true,
                swapClass: 'drag-swap',
                ghostClass: 'drag-ghost',
                chosenClass: 'drag-chosen',
                animation: 220,
                delay: 80,
                delayOnTouchOnly: true,
                onEnd: () => {
                    const a = this.$el.querySelector('[data-team-list="1"]');
                    const ids = [...a.querySelectorAll('[data-player]')].map((el) => Number(el.dataset.player));
                    navigator.vibrate?.(15);
                    this.$wire[method](ids);
                },
            }),
        );
    },

    destroy() {
        this.sortables.forEach((s) => s.destroy());
    },
});
