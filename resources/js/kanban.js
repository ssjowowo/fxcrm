import Sortable from 'sortablejs';

window.fxcrmInitKanban = function fxcrmInitKanban(boardId) {
    const board = document.getElementById(boardId);

    if (! board) {
        return;
    }

    const columns = board.querySelectorAll('[data-kanban-column]');

    columns.forEach((column) => {
        Sortable.create(column, {
            group: 'fxcrm-tasks',
            animation: 150,
            ghostClass: 'fxcrm-kanban-ghost',
            dragClass: 'fxcrm-kanban-drag',
            forceFallback: true,
            onEnd: (evt) => {
                const taskId = parseInt(evt.item.dataset.taskId, 10);
                const newStatus = evt.to.dataset.kanbanColumn;
                const previousStatus = evt.from.dataset.kanbanColumn;
                const newPosition = evt.newIndex;

                if (Number.isNaN(taskId) || ! newStatus) {
                    return;
                }

                window.Livewire.dispatch('kanban:move', {
                    taskId,
                    newStatus,
                    previousStatus,
                    newPosition,
                });
            },
        });
    });
};
