
import * as ReactDOM from 'react-dom/client'
const createReactRootById = (id: string, rDom: React.ReactNode) => {
    let el = document.getElementById(id);
    if (el) {
        let root = ReactDOM.createRoot(el)
        root.render(rDom)
    }
}
const createReactRootByEl = (el: Element, rDom: React.ReactNode) => {
    if (el) {
        let root = ReactDOM.createRoot(el)
        root.render(rDom)
    }
}

const eachNewBody = (q: string, f: (this: HTMLElement, index: number, element: HTMLElement) => false | void) => {
    if (window.newBody === undefined) return
    $(window.newBody).find(q).each(f);
}

const eachBody = (q: string, f: (this: HTMLElement, index: number, element: HTMLElement) => false | void) => {
    $(document.body).find(q).each(f);
}

export {
    createReactRootById,
    createReactRootByEl,
    eachNewBody,
    eachBody
}