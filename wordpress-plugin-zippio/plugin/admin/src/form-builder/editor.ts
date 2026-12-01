export function initWordPressEditor(editorId: string): void {
  setTimeout(() => {
    if (typeof wp !== 'undefined' && wp.editor && wp.editor.initialize) {
      wp.editor.initialize(editorId, {
        tinymce: {
          wpautop: true,
          plugins: 'charmap colorpicker hr lists paste tabfocus textcolor fullscreen wordpress wpautoresize wpeditimage wpemoji wpgallery wplink wptextpattern',
          toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,wp_more,spellchecker,fullscreen,wp_adv',
          toolbar2: 'strikethrough,hr,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help',
          height: 200,
        },
        quicktags: true,
        mediaButtons: true,
      });
    } else if (typeof tinymce !== 'undefined') {
      tinymce.init({
        selector: '#' + editorId,
        height: 200,
        menubar: false,
        plugins: 'lists link image paste help wordcount',
        toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist | link image',
      });
    } else {
      console.warn('WordPress editor not available, using textarea fallback');
    }
  }, 500);
}
