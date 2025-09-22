declare module 'legacy-modules' {

    interface DsCommon {
        presence: (str?: string | null) => string | null;
        present: (str?: string | null) => boolean;
    }
}

interface imgurEmbed {
    createIframe?: any;
    tasks: number;
}

interface Window {
    newBody?: HTMLElement;
    newUrl?: URL | Location | null;
    LazyLoad: any;
    imgurEmbed?: imgurEmbed;
    lazyLoad4SvgInstance: any;
}

// #region Extensions to global object types
interface JQueryStatic {
  publish: (eventName: string, data?: any) => void;
  subscribe: (eventName: string, handler: (...params: any[]) => void) => void;
  unsubscribe: (eventName: string, handler?: unknown) => void;
}

declare const Turbolinks: import('turbolinks').default;

declare const bootstrap: any;
declare const ds: import('legacy-modules').DsCommon;

declare const gtag: any;

declare const THREE: typeof import('three');
declare module 'troika-three-text';

declare const imgurEmbed: imgurEmbed;

