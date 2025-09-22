import { action, computed, makeObservable, observable, runInAction } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

import { CardListExtendedJson, CardRarity, CardSort, CardType, CommonCard } from "interfaces/soa/card-list-extended-json";
import { unpackStruckData } from "utils/struck_unpack";

type Order = 'asc' | 'desc';

interface State {
    cardTable: {
        currCardType: number
        currPage: number;
        orderBy: number;
        orderType: 'asc' | 'desc'
        rowsPerPage: number
    },
    cards?: CommonCard[],
    card_types?: CardType[],
    card_raritys?: CardRarity[],
    card_sorts?: CardSort[],
    card_type_filter: string[],
    card_rarity_filter: string[],
    order: Order;
    orderBy: string;
}

export default class Controller {
    @observable state: State;
    @observable settings: CardListExtendedJson;

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {
                cardTable: {
                    currCardType: 0,
                    currPage: 0,
                    orderBy: 0,
                    orderType: 'asc',
                    rowsPerPage: 5
                },
                card_type_filter: [],
                card_rarity_filter: [],
                order: 'asc',
                orderBy: "",
            };
        }
        const _settings = parseJson<CardListExtendedJson>('json-card-list');

        this.state = state;
        this.settings = _settings
        this.unpackData()

        setI18n(this.settings.i18n);
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    isCardTypeFilter(rt: string) {
        return this.card_type_filter.includes(rt)
    }

    isCardRarityFilter(rt: string) {
        return this.card_rarity_filter.includes(rt)
    }

    getCardTypeByName(rt: string) {
        return this.state.card_types?.find(obj => obj.name == rt)
    }

    getCardRarityByName(rt: string) {
        return this.state.card_raritys?.find(obj => obj.name == rt)
    }

    @computed
    get orderBy() {
        return this.state.orderBy
    }

    @computed
    get order() {
        return this.state.order
    }

    @computed
    get card_type_filter() {
        return this.state.card_type_filter
    }

    @computed
    get card_rarity_filter() {
        return this.state.card_rarity_filter
    }

    @computed
    get card_sorts() {
        return this.state.card_sorts
    }

    @computed
    get CardTypeFillterIncludes() {
        let t: string[] = [];
        this.card_type_filter.forEach((o) => {
            let a = this.getCardTypeByName(o)
            if (a) {
                t = t.concat(a.includes)
            }
        })
        return t;
    }

    @computed
    get CardTypeFillterExcludes() {
        let t: string[] = [];
        this.card_type_filter.forEach((o) => {
            let a = this.getCardTypeByName(o)
            if (a) {
                t = t.concat(a.excludes)
            }
        })
        return t;
    }

    @computed
    get CardTypeFillterDisplayFields() {
        let t: string[] = [];
        this.card_type_filter.forEach((o) => {
            let a = this.getCardTypeByName(o)
            if (a) {
                t = t.concat(a.display_fields)
            }
        })
        let ut = new Set(t);
        return Array.from(ut);
    }

    @computed
    get CardRarityFillterIncludes() {
        let t: number[] = [];
        this.card_rarity_filter.forEach((o) => {
            let a = this.getCardRarityByName(o)
            if (a) {
                t = t.concat(a.rarity)
            }
        })
        return t;
    }

    @computed
    get Sortable() {
        return this.card_sorts?.map(obj => obj.name);
    }

    @computed
    get Cards() {
        let Includes = this.CardTypeFillterIncludes;
        let Excludes = this.CardTypeFillterExcludes;
        let Raritys = this.CardRarityFillterIncludes;
        let Sortable = this.Sortable;
        return this.state.cards?.filter((obj) => ((Includes.length > 0 && Includes.includes(obj.type.toString())) || (Excludes.length > 0 && !Excludes.includes(obj.type.toString()))) && (Raritys.length == 0 || (Raritys.length > 0 && Raritys.includes(obj.rarity)))).slice().sort((a, b) => {
            var aa: any = a,
                bb: any = b;
            if (this.order == "desc") aa = b, bb = a;
            if (Sortable && Sortable.includes(this.orderBy)) {
                return aa[this.orderBy] - bb[this.orderBy]
            }
            return 0
        });
    }

    @computed
    get CardTableCardType() {
        return this.state.cardTable.currCardType;
    }

    @computed
    get CardTablePage() {
        return this.state.cardTable.currPage;
    }

    @computed
    get CardTableOrderBy() {
        return this.state.cardTable.orderBy;
    }

    @computed
    get CardTableOrderType() {
        return this.state.cardTable.orderType;
    }

    @computed
    get CardTableRowsPerPage() {
        return this.state.cardTable.rowsPerPage;
    }

    @computed
    get CardTypeNames() {
        if (this.state.card_types) {
            return this.state.card_types.map(obj => obj.name);
        }
        return [];
    }

    @computed
    get CardRarityNames() {
        if (this.state.card_raritys) {
            return this.state.card_raritys.map(obj => obj.name);
        }
        return [];
    }

    @action
    onCardTableCardTypeChanged(index: number) {
        this.state.cardTable.currCardType = index;

        this.state.cardTable.currPage = 0; // reset
    }

    @action
    onCardTablePageChanged(index: number) {
        this.state.cardTable.currPage = index;
    }

    @action
    onCardTableRowsPerPageChanged(index: number) {
        this.state.cardTable.rowsPerPage = index;

        this.state.cardTable.currPage = 0; // reset
    }

    @action
    SetCardTableOrderBy(newSeq: number) {
        this.state.cardTable.orderBy = newSeq;
    }

    @action
    SetCardTableOrder(asc: 'asc' | 'desc') {
        this.state.cardTable.orderType = asc;
    }

    @action
    unpackData = () => {
        if (this.settings.data.cards) {
            this.state.cards = unpackStruckData(this.settings.data.cards);
        }
        if (this.settings.data.card_types) {
            this.state.card_types = unpackStruckData(this.settings.data.card_types);
            if (this.card_type_filter.length == 0) {
                if (this.state.card_types.length > 0) {
                    this.state.card_type_filter.push(this.state.card_types[0].name)
                }
            }
        }
        if (this.settings.data.card_raritys) {
            this.state.card_raritys = unpackStruckData(this.settings.data.card_raritys);
        }
        if (this.settings.data.card_sorts) {
            this.state.card_sorts = unpackStruckData(this.settings.data.card_sorts);
        }
    }

    @action
    onCardTypeFilterChanged = (rt: string, bT: boolean) => {
        const i = this.state.card_type_filter.indexOf(rt)
        if (bT) {
            if (i < 0) {
                this.state.card_type_filter.push(rt)
            }
        } else {
            this.state.card_type_filter = this.state.card_type_filter.filter(name => name != rt);
        }
    }

    @action
    onCardRarityFilterChanged = (rt: string, bT: boolean) => {
        const i = this.state.card_rarity_filter.indexOf(rt)
        if (bT) {
            if (i < 0) {
                this.state.card_rarity_filter.push(rt)
            }
        } else {
            this.state.card_rarity_filter = this.state.card_rarity_filter.filter(name => name != rt);
        }
    }

    @action
    onCardSortChanged(n: string) {
        return (event: React.MouseEvent<unknown>) => runInAction(() => {
            if (this.state.orderBy == n) {
                this.state.order = this.state.order == "asc" ? "desc" : "asc";
            } else {
                this.state.orderBy = n;
                this.state.order = "asc";
            }
        });
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}