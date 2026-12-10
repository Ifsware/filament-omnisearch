const test = require('node:test')
const assert = require('node:assert/strict')
const {
    matchesShortcut,
    nextPosition,
    withRecentSearch,
    withoutRecentSearch,
    readRecentSearches,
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
