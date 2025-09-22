
import TurbolinksReload from 'core/turbolinks-reload';
import { runInAction } from 'mobx';
import * as React from 'react';
import * as ReactDOM from 'react-dom';
import { currentUrl } from 'utils/turbolinks';

type ElementFn = (container: HTMLElement, newBody?: HTMLElement) => React.ReactElement;

export default class ReactTurbolinks {
    private components = new Map<string, ElementFn>();
    private models = new Map<string, () => void>();
    private pageReady = false;
    private renderedContainers = new Set<HTMLElement>();
    private renderedModels = new Set<string>();
    private scrolled = false;
    private timeoutScroll?: number;

    constructor(private turbolinksReload: TurbolinksReload) {
        $(document).on('turbolinks:before-cache', this.handleBeforeCache);
        $(document).on('turbolinks:before-visit', this.handleBeforeVisit);
        $(document).on('turbolinks:load', this.handleLoad);
        $(document).on('turbolinks:before-render', this.handleBeforeRender);
    }

    boot = () => {
        if (!this.pageReady || window.newBody == null) return;

        for (const [name, elementFn] of this.components.entries()) {
            const containers = window.newBody.querySelectorAll(`.js-react--${name}`);

            for (const container of containers) {
                if (!(container instanceof HTMLElement) || this.renderedContainers.has(container)) {
                    continue;
                }

                this.renderedContainers.add(container);

                runInAction(() => {
                    ReactDOM.render(elementFn(container, window.newBody), container);
                });
            }
        }
    };

    initModel = () => {
        if (!this.pageReady || window.newBody == null) return;
        const pathname = currentUrl().pathname

        for (const [name, callback] of this.models.entries()) {
            if (name !== pathname) continue;

            if (this.renderedModels.has(name)) {
                continue;
            }
            this.renderedModels.add(name);

            runInAction(() => {
                callback()
            });
        }
    }

    register(name: string, elementFn: ElementFn) {
        if (this.components.has(name)) return;

        this.components.set(name, elementFn);

        this.boot();
    }

    registerModels(name: string, callback: () => void) {
        const pathname = currentUrl().pathname
        if (this.models.has(pathname)) return;

        this.models.set(pathname, callback);

        this.initModel();
    }

    runAfterPageLoad(callback: () => void) {
        if (document.body === window.newBody) {
            callback();
        } else {
            $(document).one('turbolinks:load', callback);

            return () => {
                $(document).off('turbolinks:load', callback);
            };
        }
    }

    private destroy = () => {
        const currPath = document.location.pathname;
        for (const target of this.renderedModels.values()) {
            if (target === currPath) continue;

            this.renderedModels.delete(target);
        }
        for (const target of this.renderedContainers.values()) {
            if (document.body.contains(target)) continue;

            ReactDOM.unmountComponentAtNode(target);
            this.renderedContainers.delete(target);
        }
    };

    private handleBeforeCache = () => {
        this.pageReady = false;
        window.clearTimeout(this.timeoutScroll);
    };

    private handleBeforeRender = (e: JQuery.TriggeredEvent) => {
        window.newBody = (e.originalEvent as Event & { data: { newBody: HTMLElement } }).data.newBody;
        this.setNewUrl();
        this.pageReady = true;
        this.loadScripts(false);
        this.initModel();
        this.boot();
    };

    private handleBeforeVisit = () => {
        // this.newVisit = true;
    };

    private handleLoad = () => {
        window.newBody ??= document.body;
        window.newUrl = null;
        this.pageReady = true;
        this.scrolled = false;
        $(window).off('scroll', this.handleWindowScroll);
        $(window).on('scroll', this.handleWindowScroll);

        window.setTimeout(() => {
            this.destroy();
            this.loadScripts();
            this.initModel();
            this.boot();
        }, 1);
    };

    private handleWindowScroll = () => {
        this.scrolled = this.scrolled || window.scrollX !== 0 || window.scrollY !== 0;
    };

    private loadScripts(isAsync = true) {
        if (window.newBody == null) return;

        const loadFunc = isAsync ? 'load' : 'loadSync';

        window.newBody.querySelectorAll('.js-react-turbolinks--script').forEach((script) => {
            if (script instanceof HTMLDivElement) {
                const src = script.dataset.src;
                if (src != null) {
                    void this.turbolinksReload[loadFunc](src);
                }
            }
        });
    }

    private setNewUrl() {
        const visitUrl = Turbolinks.controller.currentVisit?.redirectedToLocation?.absoluteURL
            ?? Turbolinks.controller.currentVisit?.location.absoluteURL;

        window.newUrl = visitUrl == null ? document.location : new URL(visitUrl);
    }
}