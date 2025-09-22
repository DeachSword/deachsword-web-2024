import { EventRankingExtendedJson } from "interfaces/PJSK/event-ranking-extended-json";
import { makeObservable, observable } from "mobx";
import { initConfigurations } from "utils/common";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";


interface State {

}

export default class Controller {
    @observable state: State;
    @observable settings: EventRankingExtendedJson;

    constructor(private container: HTMLElement, newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {

            };
        }
        const _settings = parseJson<EventRankingExtendedJson>('json-event-ranking');

        this.state = state;
        this.settings = _settings
        setI18n(this.settings.i18n)
        initConfigurations(this.settings.config)
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}