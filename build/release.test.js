'use strict'
const assert = require('node:assert/strict')
const { test } = require('node:test')
const fs = require('node:fs')
const path = require('node:path')
const { releaseInfo, renderReadme, renderPlugin } = require('./release')

const commit = 'c8daba97438a6e6d317053f35461ed019e54026f'
const header = fs.readFileSync(path.join(__dirname, '../dsers-aliexpress-dropshipping.php'), 'utf8')
const version = header.match(/^ \* Version: (\S+)$/m)[1]

test('the plugin version and commit identify the installation artifact', () => {
  assert.deepEqual(releaseInfo(header, commit, 'refs/heads/main', 'test'), {
    version,
    channel: 'test',
    slug: 'dsers-aliexpress-dropshipping-2026-test',
    filename: `dsers-woo-${version}-test-c8daba97438a.zip`
  })
  assert.deepEqual(releaseInfo(header, commit, 'refs/tags/v' + version, 'prod'), {
    version,
    channel: 'prod',
    slug: 'dsers-aliexpress-dropshipping-2026',
    filename: `dsers-woo-${version}-prod-c8daba97438a.zip`
  })
  const readme = 'Title\r\nStable tag: @PLUGIN_VERSION@\r\n\r\n== Changelog ==\r\n\r\n= 1.6.0 =\r\n\r\n* Change\r\n'
  assert.equal(renderReadme(readme, '1.6.0'), readme.replace('@PLUGIN_VERSION@', '1.6.0'))
})

test('the most recent changelog heading must match the built version', () => {
  const readme = 'Stable tag: @PLUGIN_VERSION@\n\n== Changelog ==\n\n= 1.6.0 =\n\n* Change\n'
  assert.throws(() => renderReadme(readme, '1.6.1'), /Changelog/)
  assert.throws(() => renderReadme(readme.replace('== Changelog ==', '== Description =='), '1.6.0'), /Changelog/)
})

test('ambiguous versions, missing provenance and mismatched tags stop a build', () => {
  assert.throws(() => releaseInfo(header + ' * Version: 1.5.7\n', commit, '', 'test'), /Version/)
  assert.throws(() => releaseInfo(header.replace('Version: ' + version, 'Version: ' + version + '-beta'), commit, '', 'test'), /Version/)
  assert.throws(() => releaseInfo(header, 'short-sha', '', 'test'), /commit/)
  assert.throws(() => releaseInfo(header, commit, 'refs/tags/v999.99.99', 'prod'), /Release tag/)
  assert.throws(() => releaseInfo(header, commit, ''), /channel/)
  assert.throws(() => releaseInfo(header, commit, '', 'staging'), /channel/)
  assert.throws(() => releaseInfo(header, commit, '', 'test', '../1.5.7'), /layout/)
  assert.throws(() => renderReadme('Stable tag: 4.3', '1.6.0'), /Stable tag/)
})

test('an upgrade for the public 1.5.7 package preserves its installed directory', () => {
  for (const channel of ['test', 'prod']) {
    const artifact = releaseInfo(header, commit, '', channel, 'legacy-1.5.7')
    assert.equal(artifact.slug, '1.5.7')
    assert.equal(artifact.filename, `dsers-woo-${version}-${channel}-legacy-1.5.7-c8daba97438a.zip`)
  }
})

test('only the Test entry has a new plugin name and test channel', () => {
  const testEntry = renderPlugin(header, 'test')
  assert.match(testEntry, /^ \* Plugin Name: DSers Test$/m)
  assert.match(testEntry, /^\$dsers_woo_test_build = true;$/m)
  assert.equal(renderPlugin(header, 'prod'), header)
  const readme = fs.readFileSync(path.join(__dirname, '../readme.txt'), 'utf8')
  assert.match(renderReadme(readme, version, 'test'), /^=== DSers Test ===$/m)
  assert.equal(renderReadme(readme, version, 'prod').split('\n')[0], readme.split('\n')[0])
  assert.throws(() => renderPlugin(header.replace('$dsers_woo_test_build = false;', ''), 'test'), /channel marker/)
})
