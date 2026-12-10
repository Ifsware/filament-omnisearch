/* === Filament Omnisearch === */

(() => {
    // ─── Pure helpers (covered by tests/js) ─────────────────────────────────

    const matchesShortcut = (event, shortcut) => {
        const parts = String(shortcut).toLowerCase().split('+')
        const key = parts[parts.length - 1]
        if (String(event.key ?? '').toLowerCase() !== key) return false
        if (parts.includes('mod') && !event.metaKey && !event.ctrlKey) return false
        if (parts.includes('ctrl') && !event.ctrlKey) return false
        if (parts.includes('meta') && !event.metaKey) return false
        if (parts.includes('shift') && !event.shiftKey) return false
        if (parts.includes('alt') && !event.altKey) return false
        return true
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

    // ─── Alpine component ───────────────────────────────────────────────────

    const omnisearch = ({ shortcutKey, recentSearchesEnabled, recentSearchesMax, recentSearchesKey }) => ({
        open: false,
        activeKey: null,
        activePreview: null,
        searchQuery: '',
        copiedId: null,
        shortcutKey,
        recentSearchesEnabled,
        pageActions: [],
        itemShortcuts: [],
        isFirstNavigation: true,
        recentSearches: readRecentSearches(window.localStorage, recentSearchesKey),
        renderedSearch: '',

        init() {
            // Recent searches used to share one key between every user of the browser
            window.localStorage.removeItem('omnisearch-recent')
            this.$wire.$hook('morphed', () => this.$nextTick(() => this.afterRender()))
        },
        afterRender() {
            const search = this.$wire.search ?? ''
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
            this.activePreview = cmd?.preview ?? null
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
            window.localStorage.setItem(recentSearchesKey, JSON.stringify(this.recentSearches))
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
            window.localStorage.removeItem(recentSearchesKey)
        },
        applyRecentSearch(term) {
            this.$wire.set('search', term)
            this.$nextTick(() => this.$refs.input.focus())
        },
        matchesShortcutString(event, shortcut) {
            return matchesShortcut(event, shortcut)
        },
        rebuildItemShortcuts() {
            const shortcuts = []
            for (const action of this.pageActions) {
                if (action.shortcut) shortcuts.push({ shortcut: action.shortcut, command: action })
            }
            for (const el of this.commandElements('[data-command]')) {
                try {
                    const cmd = JSON.parse(el.dataset.command)
                    if (cmd?.shortcut) shortcuts.push({ shortcut: cmd.shortcut, command: cmd })
                } catch {}
            }
            this.itemShortcuts = shortcuts
        },
        handleKeydown(event) {
            if (matchesShortcut(event, this.shortcutKey)) { event.preventDefault(); this.openPalette(); return }
            for (const action of this.pageActions) {
                if (action.shortcut && matchesShortcut(event, action.shortcut)) {
                    event.preventDefault()
                    this.execute(action)
                    return
                }
            }
            for (const entry of this.itemShortcuts) {
                if (matchesShortcut(event, entry.shortcut)) {
                    event.preventDefault()
                    this.execute(entry.command)
                    return
                }
            }
        },
        openPalette() {
            this.open = true
            this.activeKey = null
            this.activePreview = null
            this.$nextTick(() => {
                this.activeKey = this.commandElements('.omnisearch-topbar [data-command-key]')[0]?.dataset.commandKey ?? null
                this.$refs.input.focus()
                this.$refs.input.select()
            })
        },
        closePalette(resetSearch = true) {
            this.open = false
            this.activeKey = null
            this.activePreview = null
            this.searchQuery = ''
            if (resetSearch) {
                this.$wire.set('search', '')
            }
        },
        setActiveKey(key) {
            this.activeKey = key
            this.updatePreview()
        },
        moveWithin(items, direction) {
            const nextPos = nextPosition(items.findIndex(el => el.dataset.commandKey === this.activeKey), direction, items.length)
            if (nextPos === -1) return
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
            if (term) this.addRecentSearch(term)
            this.closePalette()
            if (!command.url) return
            const destination = new URL(command.url, window.location.origin)
            if (window.Livewire?.navigate && destination.origin === window.location.origin && !command.id?.startsWith('panel.')) {
                window.Livewire.navigate(`${destination.pathname}${destination.search}${destination.hash}`)
                return
            }
            window.location.href = destination.toString()
        },
        executeActiveCommand() {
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
