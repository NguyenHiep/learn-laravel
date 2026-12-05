/**
 * Executes legacy source in global, non-module scope (same approach as
 * jQuery's DOMEval), so top-level `var`/`function` declarations become globals.
 */
export function runClassicScript(code) {
  const script = document.createElement('script')
  script.text = code
  document.head.appendChild(script).parentNode.removeChild(script)
}
