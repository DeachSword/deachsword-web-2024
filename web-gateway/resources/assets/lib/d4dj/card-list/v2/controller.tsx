import { action, computed, makeObservable, observable, runInAction } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

import { CommonWithEncV4ExtendedJson } from "interfaces/d4dj/common-extended-json";
import { CardListV2ExtendedJson, CardV2 } from "interfaces/d4dj/card-list-extended-json";
import DsEncryptionV4 from "models/ds/DsEncryptionV4";

type Order = 'asc' | 'desc';

interface State {
    rarity: number;
    character: bigint;
    unit: number;
    attribute: number;
    order: Order;
    orderBy: string;
    showHidden: boolean;
}

export default class Controller {
    @observable state: State;
    @observable settings: CommonWithEncV4ExtendedJson;
    @observable extendedData: CardListV2ExtendedJson;
    lazy = new window.LazyLoad({});

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {
                rarity: 0,
                character: BigInt(0),
                unit: 0,
                attribute: 0,
                order: 'asc',
                orderBy: "",
                showHidden: false
            }
        }
        this.settings = parseJson<CommonWithEncV4ExtendedJson>('json-card-list');
        this.extendedData = new DsEncryptionV4().Decode(this.settings.ev4);

        setI18n(this.settings.i18n)

        this.state = state;
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @computed
    get now() {
        return this.extendedData.server_time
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
    get raritys() {
        return this.extendedData.raritys
    }

    @computed
    get characters() {
        return this.extendedData.characters
    }

    @computed
    get units() {
        return this.extendedData.units
    }

    @computed
    get attributes() {
        return this.extendedData.attributes
    }

    @computed
    get rarityState() {
        return this.state.rarity
    }

    @computed
    get characterState() {
        return this.state.character
    }

    @computed
    get unitState() {
        return this.state.unit
    }

    @computed
    get attributeState() {
        return this.state.attribute
    }

    @computed
    get isShowHidden() {
        return this.state.showHidden;
    }

    @computed
    get rarityFilters() {
        let r: number[] = [];
        for (const rk of Object.keys(this.raritys)) {
            let ri: number = +rk;
            if (this.isRarityFilter(ri)) {
                r.push(ri);
            }
        }
        return r
    }

    @computed
    get characterFilters() {
        let r: number[] = [];
        for (const rk of Object.keys(this.characters)) {
            let ri: number = +rk;
            if (this.isCharacterFilter(ri)) {
                r.push(ri);
            }
        }
        return r
    }

    @computed
    get unitFilters() {
        let r: number[] = [];
        for (const rk of Object.keys(this.units)) {
            let ri: number = +rk;
            if (this.isUnitFilter(ri)) {
                r.push(ri);
            }
        }
        return r
    }

    @computed
    get attributeFilters() {
        let r: number[] = [];
        for (const rk of Object.keys(this.attributes)) {
            let ri: number = +rk;
            if (this.isAttributeFilter(ri)) {
                r.push(ri);
            }
        }
        return r
    }

    @computed
    get newlyCards(): CardV2[] {
        let c = this.extendedData.cards,
            lt = new Date(0),
            c2: CardV2[] = [];
        for (let index = 0; index < c.length; index++) {
            const cc = c[index];
            if (cc.st <= this.now && cc.et > this.now) {
                if (cc.st > lt) {
                    lt = cc.st;
                    c2 = []
                    c2.push(cc)
                } else if (cc.st == lt) {
                    c2.push(cc)
                }
            }
        }
        return c2;
    }

    @computed
    get activeCards(): CardV2[] {
        return this.extendedData.cards.filter((cc) => {
            return (cc.st <= this.now && cc.et > this.now) || this.isShowHidden;
        });
    }

    @computed
    get filterCards() {
        let c = this.activeCards.filter((cc) => {
            const chara = this.getCharacter(cc.ch)
            if (this.rarityFilters.length > 0) {
                if (!this.rarityFilters.includes(cc.ra)) {
                    return false;
                }
            }
            if (this.characterState) {
                if (!this.characterFilters.includes(cc.ch)) {
                    return false;
                }
            }
            if (this.unitState) {
                if (!this.unitFilters.includes(chara.du)) {
                    return false;
                }
            }
            if (this.attributeState) {
                if (!this.attributeFilters.includes(cc.at)) {
                    return false;
                }
            }
            return true
        });
        c = c.slice().sort((a, b) => {
            var aa = a,
                bb = b;
            if (this.state.order == "desc") aa = b, bb = a;
            switch (this.state.orderBy) {
                case "name":
                    return this.getCardName(aa).localeCompare(this.getCardName(bb))
                case "skill-name":
                    return aa.sn.localeCompare(bb.sn)
                case "mp-0":
                    return aa.mp[0] - bb.mp[0]
                case "mp-1":
                    return aa.mp[1] - bb.mp[1]
                case "mp-2":
                    return aa.mp[2] - bb.mp[2]
                case "mp-all":
                    const sa: number = aa.mp.reduce((accumulator, currentValue) => accumulator + currentValue, 0);
                    const sb: number = bb.mp.reduce((accumulator, currentValue) => accumulator + currentValue, 0);
                    return sa - sb
                default:
                    break;
            }
            return 0
        })
        return c
    }

    getCharacter(id: number) {
        return this.extendedData.characters[id]
    }

    getCardName(card: CardV2) {
        return this.getCharacter(card.ch).nm + ` [${card.na}]`
    }

    isRarityFilter(rt: number) {
        const rk = 1 << rt;
        return (this.rarityState & rk) === rk
    }

    isCharacterFilter(rt: number) {
        const rk = BigInt(1) << BigInt(rt);
        return (this.characterState & rk) === rk
    }

    isUnitFilter(rt: number) {
        const rk = 1 << rt;
        return (this.unitState & rk) === rk
    }

    isAttributeFilter(rt: number) {
        const rk = 1 << rt;
        return (this.attributeState & rk) === rk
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

    @action
    onRarityFilterChanged(rt: number, bT: boolean) {
        if (bT) {
            this.state.rarity |= 1 << rt;
        } else {
            this.state.rarity &= ~(1 << rt);
        }
    }

    @action
    onCharacterFilterChanged(rt: number, bT: boolean) {
        if (bT) {
            this.state.character |= BigInt(1) << BigInt(rt);
        } else {
            this.state.character &= ~(BigInt(1) << BigInt(rt));
        }
    }

    @action
    onAttributeFilterChanged(rt: number, bT: boolean) {
        if (bT) {
            this.state.attribute |= 1 << rt;
        } else {
            this.state.attribute &= ~(1 << rt);
        }
    }

    @action
    onUnitFilterChanged(rt: number, bT: boolean) {
        if (bT) {
            this.state.unit |= 1 << rt;
        } else {
            this.state.unit &= ~(1 << rt);
        }
    }

    @action
    onShowHiddenChanged(bT: boolean) {
        this.state.showHidden = bT;
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}