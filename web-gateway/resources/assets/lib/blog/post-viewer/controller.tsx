import { CommonExtendedJson } from "interfaces/blog/common-extended-json";
import { makeObservable,observable } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

interface State {
}

export default class Controller {
    @observable state: State;
    @observable settings: CommonExtendedJson;

    constructor(private container: HTMLElement,private newBody: HTMLElement) {
        let state: State|null=null;
        try {
            state=JSON.parse(this.container.dataset.state??'null') as (State|null);
        } catch {
            // Do nothing if failed parsing.
        }

        if(state==null) {
            state={};
        }

        this.state=state;
        const _settings=parseJson<CommonExtendedJson>('json-blog-ext');
        this.settings=_settings;
        setI18n(this.settings.i18n);

        makeObservable(this);

        $(document).on('turbolinks:before-cache',this.saveState);
    }

    destroy() {
        this.saveState();
        $(document).off('turbolinks:before-cache',this.saveState);
    }

    private readonly saveState=() => {
        this.container.dataset.state=JSON.stringify(this.state);
    };
}