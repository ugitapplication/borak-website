
/*
 * Navigation tree editor (admin): nested drag and drop with SortableJS.
 *
 * Each menu level is its own Sortable list, all sharing one group, so an
 * item can be reordered within its level or dragged into another level.
 * The drop is checked twice: here in the browser, where a too-deep drop
 * is refused at once with a plain message, and again on the server,
 * which is the source of truth and restores the tree if a move is
 * rejected there. The menu only goes two levels down, so a drop is
 * refused when the dragged item plus its own sub-items would go deeper
 * than that. Without JavaScript the tree still works: every row keeps
 * its buttons for rename, edit, hide and delete.
 */

import Sortable from 'sortablejs';

const MAX_DEPTH = 2;

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const showMessage = (root, text) => {
    const box = root.querySelector('[data-navigation-tree-message]');

    if (!box) {
        return;
    }

    box.textContent = text;
    box.hidden = false;

    window.setTimeout(() => {
        box.hidden = true;
    }, 4000);
};

const listDepth = (list) => Number.parseInt(list.dataset.depth ?? '0', 10) || 0;

const parentIdOf = (list) => {
    const raw = list.dataset.parentId ?? '';

    return raw === '' ? null : Number.parseInt(raw, 10);
};

const initList = (list, root) => {
    if (list.dataset.sortableReady === 'true') {
        return;
    }

    list.dataset.sortableReady = 'true';

    Sortable.create(list, {
        group: 'navigation-tree',
        handle: '.nav-tree__handle',
        animation: reducedMotion ? 0 : 150,
        ghostClass: 'nav-tree__ghost',
        chosenClass: 'nav-tree__drag',
        onMove(event) {
            const dragged = event.dragged;
            const targetList = event.to;

            if (dragged.contains(targetList)) {
                return false;
            }

            const subtreeHeight = Number.parseInt(dragged.dataset.subtreeHeight ?? '0', 10) || 0;
            const targetDepth = listDepth(targetList);

            if (targetDepth + subtreeHeight > MAX_DEPTH) {
                showMessage(root, 'That spot is too deep. Menus only go two levels down, so the item stays where it was.');
                return false;
            }

            return true;
        },
        onEnd(event) {
            if (event.from === event.to && event.oldIndex === event.newIndex) {
                return;
            }

            const itemId = Number.parseInt(event.item.dataset.itemId ?? '', 10);

            if (Number.isNaN(itemId)) {
                return;
            }

            const wireId = root.getAttribute('wire:id');
            const component = wireId ? window.Livewire?.find(wireId) : null;

            if (!component) {
                return;
            }

            component.call('moveItem', itemId, parentIdOf(event.to), event.newIndex);
        },
    });
};

const initNavigationTrees = (scope = document) => {
    scope.querySelectorAll('[data-navigation-tree]').forEach((root) => {
        root.querySelectorAll('[data-sortable-list]').forEach((list) => initList(list, root));
    });
};

initNavigationTrees();

let hooksRegistered = false;

const registerMorphHook = () => {
    if (hooksRegistered || !window.Livewire) {
        return;
    }

    hooksRegistered = true;

    window.Livewire.hook('morph.updated', ({ el }) => {
        initNavigationTrees(el);
    });
};

registerMorphHook();

document.addEventListener('livewire:initialized', () => {
    registerMorphHook();
    initNavigationTrees();
});
