import { readFile } from 'node:fs/promises'
import path from 'node:path'

const CLASSIC_QUERY = /[?&]classic(?:&|=|$)/
// These files used to be concatenated into one bundle, where a file-level
// 'use strict' prologue was inert. Drop it so the legacy (sloppy) code keeps
// its original semantics now that each file is executed on its own.
const USE_STRICT_PROLOGUE = /^\uFEFF?(\s*(?:\/\/[^\n]*\n|\/\*[\s\S]*?\*\/))*\s*(['"])use strict\2;?/

/**
 * Lets ES-module entries import legacy browser scripts (Bootstrap 3, toastr,
 * Metronic, theme scripts) that expect sloppy-mode global scope.
 *
 * `import 'legacy.js?classic'` turns the file into a module that executes the
 * original source as a classic script, at the position of the import, with
 * the same semantics as a plain <script> tag.
 */
export default function classicScripts({ runtime }) {
  return {
    name: 'classic-scripts',
    enforce: 'pre',
    async load(id) {
      const queryIndex = id.indexOf('?')
      if (queryIndex === -1 || !CLASSIC_QUERY.test(id.slice(queryIndex))) {
        return null
      }

      const file = id.slice(0, queryIndex)
      this.addWatchFile(file)
      const source = (await readFile(file, 'utf8')).replace(USE_STRICT_PROLOGUE, match => match.replace(/(['"])use strict\1;?$/, ''))
      const sourceUrl = path.relative(process.cwd(), file).split(path.sep).join('/')

      return {
        code: [
          `import { runClassicScript } from ${JSON.stringify(runtime)}`,
          `runClassicScript(${JSON.stringify(`${source}\n//# sourceURL=${sourceUrl}`)})`
        ].join('\n'),
        map: { mappings: '' }
      }
    }
  }
}
