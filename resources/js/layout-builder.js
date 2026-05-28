import Sortable from 'sortablejs';

const SORTABLE_KEY = '__fxcrmSortable';

function destroySortable(el) {
    if (el && el[SORTABLE_KEY]) {
        try {
            el[SORTABLE_KEY].destroy();
        } catch (e) {
            // ignore
        }
        el[SORTABLE_KEY] = null;
    }
}

function attachSortables(root, wire) {
    if (! root) {
        return;
    }

    const palette = root.querySelector('[data-palette]');
    if (palette && ! palette[SORTABLE_KEY]) {
        palette[SORTABLE_KEY] = Sortable.create(palette, {
            group: { name: 'fxcrm-layout-fields', pull: 'clone', put: false },
            sort: false,
            animation: 150,
        });
    }

    const sectionsContainer = root.querySelector('[data-sections-container]');
    if (sectionsContainer && ! sectionsContainer[SORTABLE_KEY]) {
        sectionsContainer[SORTABLE_KEY] = Sortable.create(sectionsContainer, {
            handle: '.fxcrm-section-handle',
            animation: 150,
            ghostClass: 'fxcrm-section-ghost',
            onEnd: () => {
                const order = Array.from(sectionsContainer.children)
                    .map((el) => el.dataset.sectionIndex)
                    .filter((v) => v !== undefined);
                wire.call('reorderSections', order);
            },
        });
    }

    root.querySelectorAll('[data-fields-container]').forEach((container) => {
        if (container[SORTABLE_KEY]) {
            return;
        }

        container[SORTABLE_KEY] = Sortable.create(container, {
            group: 'fxcrm-layout-fields',
            animation: 150,
            ghostClass: 'fxcrm-field-ghost',
            onAdd: (evt) => {
                const fieldCode = evt.item.dataset.fieldCode;
                const toSection = parseInt(evt.to.dataset.sectionIndex, 10);
                const fromSectionRaw = evt.from.dataset.sectionIndex;
                const fromPalette = fromSectionRaw === undefined;
                const fromSection = fromPalette ? -1 : parseInt(fromSectionRaw, 10);
                const newPosition = evt.newIndex;

                evt.item.remove();

                wire.call('moveField', fieldCode, fromSection, toSection, newPosition, fromPalette);
            },
            onUpdate: (evt) => {
                const fieldCode = evt.item.dataset.fieldCode;
                const section = parseInt(evt.to.dataset.sectionIndex, 10);
                wire.call('moveField', fieldCode, section, section, evt.newIndex, false);
            },
        });
    });
}

window.fxcrmInitLayoutBuilder = function (root, wire) {
    if (! root) {
        return;
    }

    attachSortables(root, wire);

    if (root.__fxcrmLayoutObserved) {
        return;
    }
    root.__fxcrmLayoutObserved = true;

    const observer = new MutationObserver(() => {
        attachSortables(root, wire);
    });

    observer.observe(root, { childList: true, subtree: true });

    root.addEventListener('livewire:update', () => attachSortables(root, wire));
};
