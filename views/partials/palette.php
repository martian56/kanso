<dialog class="palette" id="palette" aria-label="Command menu">
    <div class="palette-context" data-palette-context hidden></div>
    <div class="palette-search">
        <?= icon('search', 15, 'muted') ?>
        <input type="text" class="palette-input" placeholder="Type a command or search issues..." aria-label="Type a command or search" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-controls="palette-results">
        <kbd>Esc</kbd>
    </div>
    <div class="palette-results" id="palette-results" role="listbox"></div>
    <div class="palette-footer">
        <span><kbd>↑</kbd><kbd>↓</kbd> to navigate</span>
        <span><kbd>Enter</kbd> to open</span>
        <span><kbd>Ctrl</kbd><kbd>K</kbd> to toggle</span>
    </div>
</dialog>
