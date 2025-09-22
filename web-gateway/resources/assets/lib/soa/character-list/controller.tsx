import { action, computed, makeObservable, observable } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import { CharacterListExtendedJson } from "interfaces/soa/character-list-extended-json";
import { unpackStruckData, unpackValWithKey } from "utils/struck_unpack";

interface State {
    characters?: any[]
    character_name_filter: string[]
}

export default class Controller {
    @observable state: State;
    @observable settings: CharacterListExtendedJson;

    constructor(private container: HTMLElement, newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {
                character_name_filter: []
            };
        }
        const _settings = parseJson<CharacterListExtendedJson>('json-character-list');

        this.state = state;
        this.settings = _settings

        setI18n(this.settings.i18n)
        this.unpackStruckData();
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @computed
    get character_name_filter() {
        return this.state.character_name_filter
    }

    @computed
    get characters() {
        return this.state.characters?.filter((el) => el.isAvailable).filter((el) => {
            if (this.character_name_filter.length > 0) {
                let filter = false;
                if (!filter && this.character_name_filter.includes("Event")) {
                    filter = el.collaborationId > 0
                } else if (!filter) {
                    // 處理其他名稱
                    this.character_name_filter.forEach((v2) => {
                        if (el.characterUniqueName == v2) {
                            filter = true;
                            return false;
                        }
                    })
                }
                return filter
            }
            return true;
        }) ?? []
    }

    @computed
    get characterNames() {
        let names = ["Event"];
        if (this.state.characters) {
            this.state.characters.forEach((v) => {
                if (v.isAvailable) { // 有效的
                    if (v.collaborationId == 0) { // event
                        if (!names.includes(v.characterUniqueName)) {
                            names.push(v.characterUniqueName)
                        }
                    }
                }
            })
        }
        return names
    }

    isNameFilter(rt: string) {
        return this.character_name_filter.includes(rt)
    }

    @action
    onNameFilterChanged = (rt: string, bT: boolean) => {
        const i = this.state.character_name_filter.indexOf(rt)
        if (bT) {
            if (i < 0) {
                this.state.character_name_filter.push(rt)
            }
        } else {
            this.state.character_name_filter = this.state.character_name_filter.filter(name => name != rt);
        }
    }

    @action
    unpackStruckData = () => {
        if (this.settings.data.characters && this.settings.data.characters.sk) {
            this.state.characters = unpackStruckData(this.settings.data.characters);
        }
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}