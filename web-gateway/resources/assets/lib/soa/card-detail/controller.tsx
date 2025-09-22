import { action, computed, makeObservable, observable } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import { unpackStruckData } from "utils/struck_unpack";
import { CardDetailExtendedJson, CardStory } from "interfaces/soa/card-detail-extended-json";

interface State {
    cards?: any[];
    card_storys?: CardStory[];
    card_display_values?: any[];
    skills?: any[];
    arts?: any[];
    protector_skills?: any[];
    set_effect_series?: any[];
    card_others?: any[];
    sets_page: number;
    card_evolutions?: any[];
    items?: any[];
}

export default class Controller {
    @observable state: State;
    @observable settings: CardDetailExtendedJson;

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {
                sets_page: 1
            };
        }
        const _settings = parseJson<CardDetailExtendedJson>('json-card-detail');

        this.state = state;
        this.settings = _settings
        this.unpackData()

        setI18n(this.settings.i18n);
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    getSkillById(v: number) {
        if (this.Skills) {
            return this.Skills.find(obj => obj.id == v)
        }
        return null;
    }

    getArtById(v: number) {
        if (this.Arts) {
            return this.Arts.find(obj => obj.id == v)
        }
        return null;
    }

    getProtectorSkillById(v: number) {
        if (this.ProtectorSkills) {
            return this.ProtectorSkills.find(obj => obj.id == v)
        }
        return null;
    }

    getCardsByUid(v: number) {
        if (this.CardOthers) {
            return this.CardOthers.filter(obj => obj.uid == v)
        }
        return null;
    }

    getCardEvo(card_id: number) {
        if (this.CardEvolutions) {
            return this.CardEvolutions.find(obj => obj.card_id == card_id)
        }
        return null;
    }

    getItem(v: number) {
        if (this.Items) {
            return this.Items.find(obj => obj.id == v)
        }
        return null;
    }

    @computed
    get Cards() {
        return this.state.cards;
    }

    @computed
    get CardStorys() {
        return this.state.card_storys;
    }

    @computed
    get CardDisplayeValues() {
        return this.state.card_display_values;
    }

    @computed
    get Skills() {
        return this.state.skills;
    }

    @computed
    get Arts() {
        return this.state.arts;
    }

    @computed
    get ProtectorSkills() {
        return this.state.protector_skills;
    }

    @computed
    get SetEffectSeries() {
        return this.state.set_effect_series;
    }

    @computed
    get CardOthers() {
        return this.state.card_others;
    }

    @computed
    get SetEffectMaxCount() {
        if (this.SetEffectSeries) {
            let c = 1;
            this.SetEffectSeries.forEach(v1 => {
                [1, 2, 3, 4].map(v2 => {
                    let eqs = this.getCardsByUid(v1?.[`card_uid${v2}`])
                    if (eqs) {
                        c = Math.max(c, eqs.length);
                    }
                })
            })
            return c;
        }
        return 1;
    }

    @computed
    get SetsPage() {
        return this.state.sets_page;
    }

    @action
    UpdateSetsPage = (_: any, v: number) => {
        this.state.sets_page = Math.min(v, this.SetEffectMaxCount)
    }

    @computed
    get CardEvolutions() {
        return this.state.card_evolutions;
    }

    @computed
    get Items() {
        return this.state.items;
    }

    @action
    unpackData = () => {
        if (this.settings.data.cards) {
            this.state.cards = unpackStruckData(this.settings.data.cards);
        }
        if (this.settings.data.card_storys) {
            this.state.card_storys = unpackStruckData(this.settings.data.card_storys);
        }
        if (this.settings.data.card_display_values) {
            this.state.card_display_values = unpackStruckData(this.settings.data.card_display_values);
        }
        if (this.settings.data.skills) {
            this.state.skills = unpackStruckData(this.settings.data.skills);
        }
        if (this.settings.data.arts) {
            this.state.arts = unpackStruckData(this.settings.data.arts);
        }
        if (this.settings.data.protector_skills) {
            this.state.protector_skills = unpackStruckData(this.settings.data.protector_skills);
        }
        if (this.settings.data.set_effect_series) {
            this.state.set_effect_series = unpackStruckData(this.settings.data.set_effect_series);
        }
        if (this.settings.data.card_others) {
            this.state.card_others = unpackStruckData(this.settings.data.card_others);
        }
        if (this.settings.data.card_evolutions) {
            this.state.card_evolutions = unpackStruckData(this.settings.data.card_evolutions);
        }
        if (this.settings.data.items) {
            this.state.items = unpackStruckData(this.settings.data.items);
        }
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}