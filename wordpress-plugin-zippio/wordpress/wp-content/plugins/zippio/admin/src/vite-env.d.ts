/// <reference types="vite/client" />

declare module '*.webp' {
  const url: string;
  export default url;
}

interface WpEditorSettings {
  tinymce?: Record<string, unknown>;
  quicktags?: boolean;
  mediaButtons?: boolean;
}

interface WpEditor {
  initialize?: (id: string, settings: WpEditorSettings) => void;
  getContent?: (id?: string) => string;
}

interface Wp {
  editor?: WpEditor;
}

interface TinyMceEditor {
  getContent: () => string;
}

interface TinyMceInitOptions {
  selector: string;
  height?: number;
  menubar?: boolean;
  plugins?: string;
  toolbar?: string;
}

interface TinyMce {
  init: (options: TinyMceInitOptions) => void;
  get: (id?: string) => TinyMceEditor | null;
}

declare const wp: Wp;
declare const tinymce: TinyMce;
