const test = require('node:test')
const assert = require('node:assert/strict')
const {
    matchesShortcut,
    nextPosition,
    withRecentSearch,
    withoutRecentSearch,
    readRecentSearches,
    omnisearch,
} = require('../../resources/dist/omnisearch.js')

const storage = values => ({ getItem: key => values[key] ?? null })

test('matchesShortcut accepts Cmd or Ctrl for mod', () => {
    assert.equal(matchesShortcut({ key: 'k', metaKey: true }, 'mod+k'), true)
    assert.equal(matchesShortcut({ key: 'K', ctrlKey: true }, 'mod+k'), true)
    assert.equal(matchesShortcut({ key: 'k' }, 'mod+k'), false)
})

test('matchesShortcut requires every modifier and the key', () => {
    assert.equal(matchesShortcut({ key: 'c', metaKey: true, shiftKey: true }, 'mod+shift+c'), true)
    assert.equal(matchesShortcut({ key: 'c', metaKey: true }, 'mod+shift+c'), false)
    assert.equal(matchesShortcut({ key: 'x', metaKey: true, shiftKey: true }, 'mod+shift+c'), false)
    assert.equal(matchesShortcut({ key: 'p', altKey: true }, 'alt+p'), true)
    assert.equal(matchesShortcut({}, 'alt+p'), false)
})

test('matchesShortcut allows whitespace and rejects extra or unknown modifiers', () => {
    assert.equal(matchesShortcut({ key: 'k', metaKey: true }, ' MOD + K '), true)
    assert.equal(matchesShortcut({ key: 'K', metaKey: true, shiftKey: true }, 'mod+k'), false)
    assert.equal(matchesShortcut({ key: 'k', metaKey: true, ctrlKey: true }, 'mod+k'), false)
    assert.equal(matchesShortcut({ key: 'k', ctrlKey: true, altKey: true }, 'ctrl+k'), false)
    assert.equal(matchesShortcut({ key: 'k' }, 'unknown+k'), false)
})

test('nextPosition wraps around both ends', () => {
    assert.equal(nextPosition(0, 1, 3), 1)
    assert.equal(nextPosition(2, 1, 3), 0)
    assert.equal(nextPosition(0, -1, 3), 2)
})

test('nextPosition starts at the matching end without a selection', () => {
    assert.equal(nextPosition(-1, 1, 3), 0)
    assert.equal(nextPosition(-1, -1, 3), 2)
    assert.equal(nextPosition(-1, 1, 0), -1)
})

test('arrow navigation ignores hover from scrolling until the mouse is moved', () => {
    const palette = omnisearch({})
    const results = ['image-a', 'image-b', 'navigation'].map(commandKey => ({
        dataset: { commandKey, command: '{}' },
        scrollIntoView() { palette.setActiveKey('navigation') },
    }))
    palette.$refs = { omnisearchContent: { querySelectorAll: () => results } }
    palette.$nextTick = callback => callback()
    palette.setActiveKey('navigation')

    const mouse = {
        clientX: 100,
        clientY: 200,
        movementX: 0,
        movementY: 0,
        target: { closest: () => results[2] },
    }

    palette.moveSelection(-1)
    assert.equal(palette.activeKey, 'image-b')
    palette.handleMouseMove(mouse)
    palette.setActiveKey('navigation')
    assert.equal(palette.activeKey, 'image-b')

    palette.moveSelection(-1)
    assert.equal(palette.activeKey, 'image-a')
    palette.moveSelection(1)
    assert.equal(palette.activeKey, 'image-b')

    palette.handleMouseMove({ ...mouse, clientX: 101, movementX: 1 })
    assert.equal(palette.activeKey, 'navigation')
    palette.setActiveKey('image-a')
    assert.equal(palette.activeKey, 'image-a')
})

test('preview supports images with or without text fields', t => {
    globalThis.document = { baseURI: 'https://example.test/admin' }
    t.after(() => { delete globalThis.document })
    const palette = omnisearch({})
    const result = { dataset: { commandKey: 'item-0' } }
    palette.$refs = { omnisearchContent: { querySelectorAll: () => [result] } }
    palette.searchQuery = 'image'

    const fields = [{ label: 'Folder', value: 'Products' }]
    const imagePreview = { title: 'Image', imageAlt: 'Black backpack', imageUrl: '/storage/image.jpg', fields }
    result.dataset.command = JSON.stringify({ preview: imagePreview })
    palette.setActiveKey('item-0')
    assert.deepEqual(palette.activePreview, { ...imagePreview, imageUrl: 'https://example.test/storage/image.jpg' })

    const imageOnly = { title: 'Another image', imageUrl: 'https://cdn.example.test/another.jpg' }
    result.dataset.command = JSON.stringify({ preview: imageOnly })
    palette.updatePreview()
    assert.deepEqual(palette.activePreview, imageOnly)

    const textPreview = { title: 'Text', fields }
    result.dataset.command = JSON.stringify({ preview: textPreview })
    palette.updatePreview()
    assert.deepEqual(palette.activePreview, textPreview)
})

test('preview discards unsupported image URLs and keeps its text', t => {
    globalThis.document = { baseURI: 'https://example.test/admin' }
    t.after(() => { delete globalThis.document })
    const palette = omnisearch({})
    const result = { dataset: { commandKey: 'item-0' } }
    palette.$refs = { omnisearchContent: { querySelectorAll: () => [result] } }
    palette.searchQuery = 'image'
    const fields = [{ label: 'Folder', value: 'Products' }]

    for (const imageUrl of ['javascript:alert(1)', 'data:image/svg+xml,<svg/>', 'https://[']) {
        result.dataset.command = JSON.stringify({ preview: { title: 'Image', imageUrl, fields } })
        palette.setActiveKey('item-0')
        assert.deepEqual(palette.activePreview, { title: 'Image', imageUrl: null, fields })
    }
})

test('withRecentSearch moves the term to the front and keeps the maximum', () => {
    assert.deepEqual(withRecentSearch(['a', 'b', 'c'], 'b', 5), ['b', 'a', 'c'])
    assert.deepEqual(withRecentSearch(['a', 'b', 'c'], 'd', 3), ['d', 'a', 'b'])
})

test('withoutRecentSearch removes the term', () => {
    assert.deepEqual(withoutRecentSearch(['a', 'b'], 'a'), ['b'])
})

test('readRecentSearches ignores missing or broken data', () => {
    assert.deepEqual(readRecentSearches(storage({ key: '["a","b"]' }), 'key'), ['a', 'b'])
    assert.deepEqual(readRecentSearches(storage({}), 'key'), [])
    assert.deepEqual(readRecentSearches(storage({ key: '{broken' }), 'key'), [])
    assert.deepEqual(readRecentSearches(storage({ key: '{"a":1}' }), 'key'), [])
    assert.deepEqual(readRecentSearches(storage({ key: '["a",1]' }), 'key'), ['a'])
})

test('Enter only executes a selection rendered for the current input', t => {
    const palette = omnisearch({})
    const command = { type: 'action', id: 'previous' }
    const result = { dataset: { commandKey: 'item-0', command: JSON.stringify(command) } }
    palette.$refs = {
        input: { value: 'new search' },
        results: { dataset: { renderedSearch: 'previous search' } },
        omnisearchContent: { querySelectorAll: () => [result] },
    }
    palette.activeKey = 'item-0'
    const execute = t.mock.method(palette, 'execute', () => {})

    palette.executeActiveCommand()
    assert.equal(execute.mock.callCount(), 0)

    const newCommand = { type: 'action', id: 'new' }
    result.dataset.command = JSON.stringify(newCommand)
    palette.$refs.results.dataset.renderedSearch = ' new search '
    palette.executeActiveCommand()
    assert.equal(execute.mock.callCount(), 1)
    assert.deepEqual(execute.mock.calls[0].arguments, [newCommand])
})

test('the palette initializes when localStorage access is blocked', t => {
    globalThis.window = {
        get localStorage() { throw new Error('Access denied') },
    }
    t.after(() => { delete globalThis.window })
    const palette = omnisearch({ recentSearchesEnabled: true })
    const hook = t.mock.fn()
    palette.$wire = { $hook: hook }
    palette.$refs = {}
    palette.$nextTick = callback => callback()

    palette.init()

    assert.deepEqual(palette.recentSearches, [])
    assert.equal(hook.mock.calls[0].arguments[0], 'morphed')
})

test('an action runs even when storing recent searches fails', t => {
    globalThis.window = {
        localStorage: {
            getItem: () => null,
            setItem() { throw new Error('Quota exceeded') },
        },
    }
    t.after(() => { delete globalThis.window })
    const palette = omnisearch({ recentSearchesEnabled: true, recentSearchesMax: 5 })
    const executeAction = t.mock.fn()
    palette.$refs = { input: { value: 'search term' } }
    palette.$wire = { set: () => {}, executeAction }

    palette.execute({ type: 'action', id: 'test-action' })

    assert.deepEqual(palette.recentSearches, ['search term'])
    assert.deepEqual(executeAction.mock.calls[0].arguments, ['test-action'])
})

test('global shortcuts are available after initialization and after a search morph', t => {
    const palette = omnisearch({ shortcutKey: 'mod+k' })
    const globalAction = { id: 'global', type: 'action', shortcut: 'mod+shift+u' }
    const event = { key: 'U', ctrlKey: true, shiftKey: true, preventDefault() {} }
    let morph
    palette.$wire = { $hook: (name, callback) => { morph = callback } }
    palette.$refs = { results: { dataset: { globalShortcuts: JSON.stringify([globalAction]) } } }
    palette.$nextTick = callback => callback()
    const execute = t.mock.method(palette, 'execute', () => {})

    palette.init()
    palette.handleKeydown(event)
    assert.deepEqual(execute.mock.calls[0].arguments, [globalAction])

    morph()
    palette.handleKeydown({ ...event, repeat: true })
    palette.handleKeydown({ ...event, isComposing: true })
    palette.handleKeydown(event)
    assert.equal(execute.mock.callCount(), 2)
    assert.deepEqual(execute.mock.calls[1].arguments, [globalAction])

    palette.$refs.results.dataset.globalShortcuts = '[]'
    morph()
    palette.handleKeydown(event)
    assert.equal(execute.mock.callCount(), 2)
})

test('closing the palette returns focus to the original trigger', t => {
    const palette = omnisearch({})
    const trigger = { isConnected: true, focus: t.mock.fn() }
    const input = { focus: t.mock.fn(), select: t.mock.fn() }
    const nextTicks = []
    palette.$refs = { input }
    palette.$nextTick = callback => nextTicks.push(callback)

    palette.openPalette(trigger)
    nextTicks.shift()()
    assert.equal(input.focus.mock.callCount(), 1)

    palette.openPalette(input)
    nextTicks.shift()()
    palette.closePalette(false)
    nextTicks.shift()()
    assert.equal(trigger.focus.mock.callCount(), 1)
    assert.equal(input.focus.mock.callCount(), 2)
})

test('navigation ignores unsafe schemes and still accepts relative routes', t => {
    const navigate = t.mock.fn()
    globalThis.window = {
        location: { origin: 'https://example.test', href: 'https://example.test/dashboard' },
        Livewire: { navigate },
    }
    t.after(() => { delete globalThis.window })
    const palette = omnisearch({})
    palette.$refs = {}
    palette.$wire = { set() {} }

    palette.execute({ type: 'url', url: 'javascript:' })
    palette.execute({ type: 'url', url: 'data:,' })
    assert.equal(window.location.href, 'https://example.test/dashboard')
    assert.equal(navigate.mock.callCount(), 0)

    palette.execute({ type: 'url', url: '/settings' })
    assert.deepEqual(navigate.mock.calls[0].arguments, ['/settings'])
})
