'use strict'

function releaseInfo (header, commit, ref, channel, layout = 'standard') {
  const fields = [...header.matchAll(/^[ \t]*\*[ \t]+Version:[ \t]*([^\r\n]*)/gm)]
  const version = fields.length === 1 ? fields[0][1].trim() : ''
  if (!/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/.test(version)) {
    throw new Error('Expected one numeric X.Y.Z Version in the plugin header')
  }
  if (!/^[a-f0-9]{40}$/.test(commit || '')) {
    throw new Error('Expected a full Git commit SHA for the installation package')
  }
  if (ref && ref.startsWith('refs/tags/') && ref !== 'refs/tags/v' + version) {
    throw new Error('Release tag must be v' + version + ' for this plugin version')
  }
  if (channel !== 'test' && channel !== 'prod') {
    throw new Error('Expected a test or prod release channel')
  }
  if (layout !== 'standard' && layout !== 'legacy-1.5.7') {
    throw new Error('Expected a standard or legacy-1.5.7 installation layout')
  }
  const legacy = layout === 'legacy-1.5.7'
  return {
    version,
    channel,
    slug: legacy ? '1.5.7' : 'dsers-aliexpress-dropshipping-2026' + (channel === 'test' ? '-test' : ''),
    filename: `dsers-woo-${version}-${channel}${legacy ? '-legacy-1.5.7' : ''}-${commit.slice(0, 12)}.zip`
  }
}

function renderPlugin (entry, channel) {
  const marker = /^\$dsers_woo_test_build = false;$/gm
  if ((entry.match(marker) || []).length !== 1) {
    throw new Error('Expected one plugin channel marker')
  }
  if (channel === 'prod') return entry
  if (channel !== 'test') throw new Error('Expected a test or prod release channel')
  return entry
    .replace(/^ \* Plugin Name: .+$/m, ' * Plugin Name: DSers Test')
    .replace(marker, '$dsers_woo_test_build = true;')
}

function renderReadme (readme, version, channel = 'prod') {
  const pattern = /^Stable tag:[^\r\n]*/gim
  const fields = readme.match(pattern)
  if (!fields || fields.length !== 1 || fields[0] !== 'Stable tag: @PLUGIN_VERSION@') {
    throw new Error('Expected one Stable tag placeholder in readme.txt')
  }
  const latestChange = readme.match(/^== Changelog ==[ \t]*\r?\n(?:[ \t]*\r?\n)*= ([\d.]+) =[ \t]*\r?$/m)
  if (latestChange?.[1] !== version) {
    throw new Error('Expected the first Changelog entry in readme.txt to be ' + version)
  }
  const rendered = readme.replace(pattern, 'Stable tag: ' + version)
  return channel === 'test' ? rendered.replace(/^=== .+ ===$/m, '=== DSers Test ===') : rendered
}

module.exports = { releaseInfo, renderReadme, renderPlugin }
