/* === Filament Omnisearch === */

(() => {
    // ─── Pure helpers (covered by tests/js) ─────────────────────────────────

    const matchesShortcut = (event, shortcut) => {
        const modifiers = String(shortcut ?? '').toLowerCase().split('+').map(part => part.trim())
        const key = modifiers.pop()
        if (!key || String(event.key ?? '').toLowerCase() !== key) return false
        if (modifiers.some(modifier => !['mod', 'ctrl', 'meta', 'shift', 'alt'].includes(modifier))) return false
        if (Boolean(event.shiftKey) !== modifiers.includes('shift')) return false
        if (Boolean(event.altKey) !== modifiers.includes('alt')) return false

        const ctrl = modifiers.includes('ctrl')
        const meta = modifiers.includes('meta')
        const ctrlPressed = Boolean(event.ctrlKey)
        const metaPressed = Boolean(event.metaKey)

        if (modifiers.includes('mod')) {
            return (ctrlPressed && metaPressed === meta) || (metaPressed && ctrlPressed === ctrl)
        }

        return ctrlPressed === ctrl && metaPressed === meta
    }

    // Position to move to in a list of `length` items, wrapping around both ends
    const nextPosition = (currentPosition, direction, length) => {
        if (length === 0) return -1
        if (currentPosition === -1) return direction >= 0 ? 0 : length - 1
        return (currentPosition + direction + length) % length
    }

    const withRecentSearch = (recentSearches, term, max) =>
        [term, ...recentSearches.filter(s => s !== term)].slice(0, max)

    const withoutRecentSearch = (recentSearches, term) =>
        recentSearches.filter(s => s !== term)

    const readRecentSearches = (storage, key) => {
        try {
            const value = JSON.parse(storage.getItem(key) || '[]')
            return Array.isArray(value) ? value.filter(s => typeof s === 'string') : []
        } catch {
            return []
        }
    }

    const useRecentSearchesStorage = (callback) => {
        try {
            return callback(window.localStorage)
        } catch {
            return undefined
        }
    }

    // ─── Alpine component ───────────────────────────────────────────────────

    const omnisearch = ({ shortcutKey, recentSearchesEnabled, recentSearchesMax, recentSearchesKey }) => ({
        open: false,
        activeKey: null,
        activePreview: null,
        keyboardNavigating: false,
        pointerPosition: null,
        searchQuery: '',
        copiedId: null,
        shortcutKey,
        recentSearchesEnabled,
        pageActions: [],
        itemShortcuts: [],
        returnFocusTo: null,
        recentSearches: useRecentSearchesStorage(storage => readRecentSearches(storage, recentSearchesKey)) ?? [],
        renderedSearch: '',

        init() {
            // Recent searches used to share one key between every user of the browser
            useRecentSearchesStorage(storage => storage.removeItem('omnisearch-recent'))
            this.$wire.$hook('morphed', () => this.$nextTick(() => this.afterRender()))
            this.$nextTick(() => this.rebuildItemShortcuts())
        },
        afterRender() {
            const search = this.$refs.results?.dataset.renderedSearch ?? ''
            if (search !== this.renderedSearch) {
                this.renderedSearch = search
                if (search.trim()) this.highlightFirstResult()
            }
            this.updatePreview()
            this.rebuildItemShortcuts()
        },
        commandElements(selector = '[data-command-key]') {
            return [...(this.$refs.omnisearchContent?.querySelectorAll(selector) ?? [])]
        },
        activeElement() {
            return this.commandElements().find(el => el.dataset.commandKey === this.activeKey) ?? null
        },
        highlightFirstResult() {
            const first = this.$refs.results?.querySelector('[data-command-key]') ?? this.commandElements()[0]
            this.activeKey = first?.dataset.commandKey ?? null
        },
        updatePreview() {
            if (!this.searchQuery.trim()) {
                this.activePreview = null
                return
            }
            const el = this.activeElement()
            const cmd = el ? JSON.parse(el.dataset.command ?? 'null') : null
            const preview = cmd?.preview ?? null
            if (!preview?.imageUrl) {
                this.activePreview = preview
                return
            }

            let imageUrl = null
            if (typeof preview.imageUrl === 'string' && preview.imageUrl.trim()) {
                try {
                    const url = new URL(preview.imageUrl, document.baseURI)
                    if (url.protocol === 'https:' || url.protocol === 'http:') imageUrl = url.href
                } catch {}
            }

            this.activePreview = { ...preview, imageUrl }
        },
        copyFallback(text) {
            const el = document.createElement('textarea')
            el.value = text
            el.style.cssText = 'position:fixed;opacity:0;pointer-events:none'
            document.body.appendChild(el)
            el.select()
            document.execCommand('copy')
            document.body.removeChild(el)
        },
        storeRecentSearches() {
            useRecentSearchesStorage(storage => storage.setItem(recentSearchesKey, JSON.stringify(this.recentSearches)))
        },
        addRecentSearch(term) {
            if (!this.recentSearchesEnabled || !term.trim()) return
            this.recentSearches = withRecentSearch(this.recentSearches, term, recentSearchesMax)
            this.storeRecentSearches()
        },
        removeRecentSearch(term) {
            this.recentSearches = withoutRecentSearch(this.recentSearches, term)
            this.storeRecentSearches()
        },
        clearRecentSearches() {
            this.recentSearches = []
            useRecentSearchesStorage(storage => storage.removeItem(recentSearchesKey))
        },
        applyRecentSearch(term) {
            this.$wire.set('search', term)
            this.$nextTick(() => this.$refs.input.focus())
        },
        rebuildItemShortcuts() {
            const shortcuts = JSON.parse(this.$refs.results?.dataset.globalShortcuts ?? '[]')
            for (const el of this.commandElements('[data-command]:not([data-command-key^="page-"])')) {
                try {
                    const cmd = JSON.parse(el.dataset.command)
                    if (cmd?.shortcut) shortcuts.push(cmd)
                } catch {}
            }
            this.itemShortcuts = shortcuts
        },
        handleKeydown(event) {
            if (event.defaultPrevented || event.isComposing) return
            if (matchesShortcut(event, this.shortcutKey)) {
                event.preventDefault()
                if (!event.repeat) this.openPalette()
                return
            }
            const command = [...this.pageActions, ...this.itemShortcuts].find(item => matchesShortcut(event, item.shortcut))
            if (!command) return

            event.preventDefault()
            if (!event.repeat) this.execute(command)
        },
        isUnmodifiedKey(event) {
            return !event.isComposing && !event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey
        },
        openPalette(trigger = document.activeElement) {
            if (!this.open) this.returnFocusTo = trigger
            this.open = true
            this.activeKey = null
            this.activePreview = null
            this.keyboardNavigating = false
            this.$nextTick(() => {
                if (!this.open) return
                this.activeKey = this.commandElements('.omnisearch-topbar [data-command-key]')[0]?.dataset.commandKey ?? null
                this.$refs.input.focus()
                this.$refs.input.select()
            })
        },
        closePalette(resetSearch = true, restoreFocus = true) {
            const previousFocus = this.returnFocusTo
            this.returnFocusTo = null
            this.open = false
            this.activeKey = null
            this.activePreview = null
            this.keyboardNavigating = false
            this.searchQuery = ''
            if (resetSearch) {
                this.$wire.set('search', '')
            }
            if (restoreFocus && previousFocus?.isConnected) {
                this.$nextTick(() => {
                    if (!this.open && previousFocus.isConnected) previousFocus.focus({ preventScroll: true })
                })
            }
        },
        setActiveKey(key) {
            if (this.keyboardNavigating) return

            this.activeKey = key
            this.updatePreview()
        },
        handleMouseMove(event) {
            const { clientX, clientY, movementX, movementY } = event
            const previous = this.pointerPosition
            if (previous?.x === clientX && previous.y === clientY) return

            this.pointerPosition = { x: clientX, y: clientY }
            if (!this.keyboardNavigating || (!previous && movementX === 0 && movementY === 0)) return

            this.keyboardNavigating = false
            const key = event.target.closest('[data-command-key]')?.dataset.commandKey
            if (key) this.setActiveKey(key)
        },
        moveWithin(items, direction) {
            const nextPos = nextPosition(items.findIndex(el => el.dataset.commandKey === this.activeKey), direction, items.length)
            if (nextPos === -1) return

            this.keyboardNavigating = true
            this.activeKey = items[nextPos].dataset.commandKey
            this.$nextTick(() => items[nextPos]?.scrollIntoView({ block: 'nearest' }))
        },
        moveSelection(direction) {
            this.moveWithin(this.commandElements(), direction)
        },
        isTopbarActive() {
            return this.commandElements('.omnisearch-topbar [data-command-key]').some(el => el.dataset.commandKey === this.activeKey)
        },
        moveTopbar(direction) {
            this.moveWithin(this.commandElements('.omnisearch-topbar [data-command-key]'), direction)
        },
        execute(command) {
            if (!command) return
            const term = this.$refs.input?.value?.trim()
            if (command.type === 'modal') {
                this.closePalette(false)
                requestAnimationFrame(() => {
                    window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: command.modalId } }))
                    this.$wire.set('search', '')
                })
                return
            }
            if (command.type === 'action') {
                if (term) this.addRecentSearch(term)
                this.closePalette()
                this.$wire.executeAction(command.id)
                return
            }
            if (command.type === 'clipboard') {
                const text = command.text ?? ''
                const markCopied = () => {
                    this.copiedId = command.id
                    setTimeout(() => { this.copiedId = null; this.closePalette() }, 1000)
                }
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(markCopied).catch(() => {
                        this.copyFallback(text)
                        markCopied()
                    })
                } else {
                    this.copyFallback(text)
                    markCopied()
                }
                return
            }
            if (command.type === 'recent') { this.applyRecentSearch(command.term); return }
            if (command.type === 'clear') { this.clearRecentSearches(); return }
            if (!command.url) return

            let destination
            try {
                destination = new URL(command.url, window.location.origin)
            } catch {
                return
            }
            if (['javascript:', 'data:', 'vbscript:'].includes(destination.protocol)) return

            if (term) this.addRecentSearch(term)
            this.closePalette()
            if (window.Livewire?.navigate && destination.origin === window.location.origin && !command.id?.startsWith('panel.')) {
                window.Livewire.navigate(`${destination.pathname}${destination.search}${destination.hash}`)
                return
            }
            window.location.href = destination.toString()
        },
        executeActiveCommand() {
            const query = this.$refs.input?.value.trim() ?? ''
            if (query !== this.$refs.results?.dataset.renderedSearch?.trim()) return

            const el = this.activeElement()
            this.execute(el ? JSON.parse(el.dataset.command ?? 'null') : null)
        },
    })

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { matchesShortcut, nextPosition, withRecentSearch, withoutRecentSearch, readRecentSearches, omnisearch }
        return
    }

    const register = () => window.Alpine.data('omnisearch', omnisearch)

    if (window.Alpine) {
        register()
    } else {
        document.addEventListener('alpine:init', register)
    }
})()
