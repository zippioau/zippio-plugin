/** @typedef {import('postcss').Plugin} PostcssPlugin */

/** @returns {PostcssPlugin} */
export default function zippioImportant() {
  return {
    postcssPlugin: 'zippio-important',
    Declaration(decl) {
      if (!decl.important) {
        decl.important = true;
      }
    },
  };
}

zippioImportant.postcss = true;