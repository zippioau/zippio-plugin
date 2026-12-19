/** @typedef {import('postcss').Plugin} PostcssPlugin */

function isInsideKeyframes(decl) {
  const rule = decl.parent;
  if (!rule || rule.type !== 'rule') {
    return false;
  }

  const atRule = rule.parent;
  return Boolean(
    atRule
    && atRule.type === 'atrule'
    && /keyframes$/i.test(atRule.name),
  );
}

/** @returns {PostcssPlugin} */
export default function zippioImportant() {
  return {
    postcssPlugin: 'zippio-important',
    Declaration(decl) {
      if (isInsideKeyframes(decl)) {
        return;
      }

      if (!decl.important) {
        decl.important = true;
      }
    },
  };
}

zippioImportant.postcss = true;