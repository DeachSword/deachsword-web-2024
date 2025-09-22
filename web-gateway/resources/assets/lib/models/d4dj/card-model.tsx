import { each } from "jquery";
import { action, computed, makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";

import { createReactRootByEl } from '../common';

interface CardState {
    id: number;
    name: string | undefined | null;
    img: string;
    lv: number;
    sklv: number;
    extlv: number;
    star: number;
    evolutionLv: number;
    isSp: boolean;
    isNV: boolean;
    attr: AttrType;
    dj_unit: DjUnitType,
    card_type: CardType
}

interface CardRarityIconProp {
    seq: number;
}

enum IllustType {
    Normal = 0,
    Evolution = 1
}

enum RarityIconType {
    None = 0,
    Normal = 5,
    Evolution = 6
}

enum RarityType {
    None = 0,
    N = 1,
    R = 2,
    SR = 3,
    SSR = 4,
    CP = 5,
    NV = 6,
    SP = 7
}

enum AttrType {
    None = 0,
    Street,
    Party,
    Cute,
    Cool,
    Elegant
}

enum DjUnitType {
    None = 0,
    MMD,
    PP,
    PM,
    HA,
    LND,
    LL
}

enum CardType {
    None = 0,
    S = 7,
    N = 8,
    B = 10
}

export default class CardModel {
    @observable state: CardState;
    illustImgs: JQuery<HTMLImageElement>[];
    rarityImgs: JQuery<HTMLElement>[];
    exTrainingBg: JQuery<HTMLElement> | null;
    exTrainingImgs: JQuery<HTMLElement>[];
    imgSrcKey: string;

    constructor(private container: HTMLElement, preload: boolean = false) {
        let state: CardState | null = null;
        let needInit = false;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (CardState | null);
        } catch {
            // Do nothing if failed parsing.
        }
        this.illustImgs = [];
        this.rarityImgs = [];
        this.exTrainingBg = null;
        this.exTrainingImgs = [];
        this.imgSrcKey = preload ? "srcset" : "data-srcset"
        if (state == null) {
            needInit = true;
            state = {
                id: 0,
                name: $(container).data('bsOriginalTitle'),
                img: "",
                lv: 1,
                sklv: 1,
                extlv: 0,
                star: 0,
                evolutionLv: -1,
                isSp: false,
                isNV: false,
                attr: AttrType.None,
                dj_unit: DjUnitType.None,
                card_type: CardType.None,
            };
        }
        this.state = state;
        this.initRarityRender(needInit); // init sp_flag
        this.initIconRender(needInit);
        this.initLvRender();
        this.initExTrainingRender(needInit);
        this.initSubReader();

        this.setCardLvl(this.state.lv);
        this.setCardExtLvl(this.state.extlv);
        this.setCardEvolutionLv(this.state.evolutionLv);
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    initIconRender = (needInit: boolean) => {
        let img_url = "";
        $(this.container).children(".card--div_card-img").each((i, d: HTMLImageElement) => {
            if (!needInit) {
                this.illustImgs.push($(d));
                return;
            }
            img_url = $(d).attr("src") ?? $(d).data("src") ?? "";
            this.state.img = img_url;
            this.illustImgs.push($(d));
            const iconType2 = this.checkIllustTypeByUrl(img_url) == IllustType.Normal ? IllustType.Evolution : IllustType.Normal;
            this.state.card_type = this.checkCardTypeByUrl(img_url)
            if (this.state.isNV || this.state.isSp || this.getCardRarity < 3) {
                return;
            }
            var img_url2 = img_url.replace(/\/[0-9\/]*?\.png/, `/${this.state.id}/${iconType2.toString()}.png`);
            var icon2 = $(d).clone();
            icon2.attr("data-src", img_url2);
            icon2.attr(this.imgSrcKey, img_url2);
            icon2.attr("src", null);
            $(d).parent().append(icon2);
            this.illustImgs.push(icon2);
        })
    }

    initLvRender = () => {
        let lv_div, sklv_div;
        $(this.container).find(".card--div_card-display-lv").each((_, d) => {
            lv_div = $(d);
            let lv = Number(lv_div.html());
            this.state.lv = lv
            createReactRootByEl(d, this.renderCardLvl())
        })
        $(this.container).find(".card--div_card-display-sk_lv").each((_, d) => {
            sklv_div = $(d);
            let lv = Number(sklv_div.html());
            this.state.sklv = lv
            createReactRootByEl(d, this.renderCardSkLvl())
        })
    }

    initRarityRender = (needInit: boolean) => {
        let rarityImgEl: JQuery<HTMLElement>;
        $(this.container).find(".card--div_card-img-rarity").each((_, d) => {
            if (!needInit) {
                this.rarityImgs.push($(d));
                return;
            }
            if (rarityImgEl === undefined) {
                rarityImgEl = $(d).parent();
            }
            let iconType = this.checkRarityIconType(d);
            this.state.isSp = this.checkRarityIconIsSp(d);
            let spFlag = this.state.isSp ? `Sp_` : "";
            if (!this.state.isSp) {
                this.state.isNV = this.checkRarityIconIsNV(d);
                if (this.state.isNV) spFlag = 'Nv_';
            }
            let iconType2 = iconType == RarityIconType.Normal ? RarityIconType.Evolution : RarityIconType.Normal;
            var icon2 = $(d).clone();
            icon2.attr("data-src", `/db/d4dj/images/ab/_/CharaIcon_RarityIcon_${spFlag}${RarityIconType[iconType2]}.png`);
            icon2.attr(this.imgSrcKey, `/db/d4dj/images/ab/_/CharaIcon_RarityIcon_${spFlag}${RarityIconType[iconType2]}.png`);
            icon2.attr("src", null);
            rarityImgEl.append(icon2);
            this.rarityImgs.push($(d));
            this.rarityImgs.push(icon2);
        })
        this.state.star = this.rarityImgs.length / 2;
    }

    initExTrainingRender = (needInit: boolean) => {
        let el: JQuery<HTMLElement> | undefined = undefined;
        let el2: JQuery<HTMLElement> | undefined = undefined;
        let ext_lvs = [1, 2, 3, 4];
        $(this.container).find(".card--div_card-img-ext_lv").each((_, d) => {
            if (!needInit) {
                this.exTrainingImgs.push($(d));
                return;
            }
            if (el === undefined) {
                el = $(d).parent();
                el2 = $(d);
            }
            let ext_lv = this.checkExtTraningLvlByEl(el2!);
            let index = ext_lvs.indexOf(ext_lv);
            if (index >= 0) {
                ext_lvs.splice(index, 1);
            }
        });
        $(this.container).find(".card--div_card-img-ext_bg").each((_, d) => {
            this.exTrainingBg = $(d);
        });
        if (el !== undefined && el2 !== undefined) {
            ext_lvs.map((lv, i) => {
                var icon2 = el2!.clone();
                icon2.attr("data-src", `/db/d4dj/images/ab/_/ExTraining_CardIcon_${lv}.png`);
                icon2.attr(this.imgSrcKey, `/db/d4dj/images/ab/_/ExTraining_CardIcon_${lv}.png`);
                icon2.attr("src", null);
                el!.append(icon2);
                this.exTrainingImgs.push(icon2);
            })
            this.exTrainingImgs.push(el2);
        }
    }

    initSubReader() {
        let attr_re = new RegExp(/\/CharaIcon_TypeIcon_(.*)\.png/);
        let dj_unit_re = new RegExp(/\/CharaIcon_DjUnitIcon_(.*)\.png/);
        $(this.container).find(".card--div_card-img-attr").each((_, d) => {
            let img = $(d).attr("src") ?? $(d).data("src") ?? "";
            var res = attr_re.exec(img);
            if (res && res.length > 1) {
                const attr_name = res[1];
                if (Object.values(AttrType).includes(attr_name)) {
                    this.state.attr = Object.values(AttrType).indexOf(attr_name);
                }
            }
        });
        $(this.container).find(".card--div_card-img-djUnit").each((_, d) => {
            let img = $(d).attr("src") ?? $(d).data("src") ?? "";
            var res = dj_unit_re.exec(img);
            if (res && res.length > 1) {
                const dj_unit_name = res[1];
                if (Object.values(DjUnitType).includes(dj_unit_name)) {
                    this.state.dj_unit = Object.values(DjUnitType).indexOf(dj_unit_name);
                }
            }
        });
    }

    checkCardTypeByUrl = (url: string) => {
        let re = new RegExp(/\/ab\/card_(.*)\//);
        var res = re.exec(url);
        if (res && res.length > 1) {
            switch (res[1]) {
                case "icon":
                    return CardType.S;
                case "bicon":
                    return CardType.N;
                case "chara":
                    return CardType.B;
            }
        }
        return CardType.None;
    }

    checkIllustTypeByUrl = (url: string) => {
        let re = new RegExp(/\/([0-9\/]*?)\.png/);
        var res = re.exec(url);
        if (res && res.length > 1) {
            let cardIdAndIllustType = res[1]
            if (cardIdAndIllustType.includes('/')) {
                const s = cardIdAndIllustType.split('/')
                this.state.id = Number(s[0])
                cardIdAndIllustType = s[1]
            } else {
                this.state.id = Number(cardIdAndIllustType)
                cardIdAndIllustType = "0"
            }
            switch (cardIdAndIllustType) {
                case "0":
                    return IllustType.Normal;
                case "1":
                    return IllustType.Evolution;
            }
        }
        return IllustType.Normal
    }

    checkRarityIconType = (el: Element | JQuery<HTMLElement>) => {
        let img = $(el).attr("src") ?? $(el).data("src") ?? "";
        let re = new RegExp(/CharaIcon_RarityIcon_(.*?)\.png/);
        var res = re.exec(img);
        if (res && res.length > 1) {
            if (res[1].endsWith('Normal')) return RarityIconType.Normal;
            if (res[1].endsWith('Evolution')) return RarityIconType.Evolution;
        }
        return RarityIconType.None
    }

    checkRarityIconIsSp = (el: Element | JQuery<HTMLElement>) => {
        let img = $(el).attr("src") ?? $(el).data("src") ?? "";
        let re = new RegExp(/CharaIcon_RarityIcon_Sp_(.*?)\.png/);
        var res = re.exec(img);
        if (res && res.length > 1) {
            return true;
        }
        return false;
    }

    checkRarityIconIsNV = (el: Element | JQuery<HTMLElement>) => {
        let img = $(el).attr("src") ?? $(el).data("src") ?? "";
        let re = new RegExp(/CharaIcon_RarityIcon_Nv_(.*?)\.png/);
        var res = re.exec(img);
        if (res && res.length > 1) {
            return true;
        }
        return false;
    }

    checkExtTraningLvlByEl = (el: Element | JQuery<HTMLElement>) => {
        let img = $(el).attr("src") ?? $(el).data("src") ?? "";
        const ext_lvs = [1, 2, 3, 4];
        let re = new RegExp(/\/ExTraining_CardIcon_([0-9]*?)\.png/);
        var res = re.exec(img);
        if (res && res.length > 1) {
            let lv = Number(res[1]);
            if (ext_lvs.includes(lv)) {
                return lv;
            }
        }
        return 0;
    }

    CardLvl = observer(() => {
        return <>
            {this.state.lv}
        </>
    })

    CardSkLvl = observer(() => {
        return <>
            {this.state.sklv}
        </>
    })

    CardRarityIcon = observer((data: CardRarityIconProp) => {
        return <>
            {/* 成員星數卡面 */}
            {data.seq}
        </>
    })

    renderCardLvl = () => (
        <this.CardLvl />
    );

    renderCardSkLvl = () => (
        <this.CardSkLvl />
    );

    renderCardRarityIcon = (seq: number) => (
        <this.CardRarityIcon seq={seq} />
    );

    @computed
    get cardId() {
        return this.state.id;
    }

    @computed
    get getCardMaxLv() {
        return 10 * this.getCardRarity;
    }

    @computed
    get CardMaxLvlIfEvolution() {
        let m = this.getCardMaxLv;
        if (this.getCardRarity >= 3) {
            return m * 2;
        }
        return m;
    }

    @computed
    get getCardRarity() {
        return this.state.star;
    }

    @computed
    get cardRarityType() {
        if (this.state.isSp) {
            switch (this.getCardRarity) {
                case 3:
                    return RarityType.CP;
            }
            return RarityType.SP;
        }
        if (this.state.isNV) return RarityType.NV;
        switch (this.getCardRarity) {
            case 1:
                return RarityType.N;
            case 2:
                return RarityType.R;
            case 3:
                return RarityType.SR;
            case 4:
                return RarityType.SSR;
        }
        return RarityType.None;
    }

    @computed
    get cardAttrType() {
        return this.state.attr;
    }

    @computed
    get cardDjUnitType() {
        return this.state.dj_unit;
    }

    @computed
    get cardName() {
        return this.state.name;
    }

    @computed
    get getCardEvolutionLv() {
        let maxLv = this.getCardMaxLv;
        if (this.state.star >= 3) {
            if (this.state.lv > maxLv) {
                let d = this.state.lv - maxLv;
                return Math.ceil(d / 10);
            }
        }
        return 0;
    }

    @computed
    get cardType() {
        return this.state.card_type;
    }

    @computed
    get cardUnitId() {
        return `${this.cardName}_${this.cardType}`;
    }

    @action
    setCardLvl(lv: number) {
        if (lv < 0 || lv > this.CardMaxLvlIfEvolution) return;
        this.state.lv = lv;
        let newEvolutionLv = this.getCardEvolutionLv;
        if (newEvolutionLv !== this.state.evolutionLv) {
            this.state.evolutionLv = newEvolutionLv;
            this.setCardEvolutionLv(this.getCardEvolutionLv);
        }
    }
    @action
    setCardSkillLvl(lv: number) {
        let sk_lvs = [1, 2, 3, 4, 5];
        if (sk_lvs.includes(lv)) {
            this.state.sklv = lv;
        }
    }

    @action
    setCardExtLvl(lv: number) {
        if (lv > 4 || lv < 0) return;
        this.state.extlv = lv;
        each(this.exTrainingImgs, (_, el) => {
            let ext_lv = this.checkExtTraningLvlByEl(el!);
            if (ext_lv !== lv) {
                el.hide();
            } else {
                el.show();
            }
        });
        if (lv === 0) {
            this.exTrainingBg?.hide();
        } else {
            this.exTrainingBg?.show();
        }
    }

    @action
    setCardEvolutionLv(lv: number) {
        lv--;
        if (!this.state.isSp && !this.state.isNV) {
            each(this.illustImgs, (_, img) => {
                const img_url = img.attr("src") ?? img.data("src") ?? "";
                let illustType = this.checkIllustTypeByUrl(img_url);
                if (lv >= 0) {
                    if (illustType == IllustType.Evolution) {
                        img.show();
                    } else {
                        img.hide();
                    }
                } else {
                    if (illustType == IllustType.Evolution) {
                        img.hide();
                    } else {
                        img.show();
                    }
                }
            })
        }
        each(this.rarityImgs, (_, img) => {
            let iconType = this.checkRarityIconType(img);
            let seq = Number(img.data("ds-seq") ?? 0);
            if (lv >= seq) {
                if (iconType == RarityIconType.Evolution) {
                    img.show();
                } else {
                    img.hide();
                }
            } else {
                if (iconType == RarityIconType.Evolution) {
                    img.hide();
                } else {
                    img.show();
                }
            }
        });
    }

    destroy() {
        this.saveState();
        $(document).off('turbolinks:before-cache', this.saveState);
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}

export { RarityType, AttrType, DjUnitType };