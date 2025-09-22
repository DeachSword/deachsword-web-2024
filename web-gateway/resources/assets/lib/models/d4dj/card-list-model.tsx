import CardFilterTool from "components/d4dj/card-filter-tool";
import { Card, CardListExtendedJson } from "interfaces/d4dj/card-list-extended-json";
import { each } from "jquery";
import { action, makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import { eachNewBody } from "models/common";
import * as React from "react";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import CardListDivModel from "./card-list-div-model";

interface CardListSettings {
    card_lv: number;

}

export default class CardListModel {
    @observable state: CardListSettings;
    settings: CardListExtendedJson;
    @observable
    cardDivs: CardListDivModel[] = [];
    cards_el: JQuery<HTMLElement> | null = null;

    constructor() {
        const _settings = parseJson<CardListExtendedJson>('json-card-list');

        this.state = {
            card_lv: 1
        }
        this.settings = _settings;
        setI18n(_settings.i18n)
        makeObservable(this);
    }

    CurrentCardList = observer(() => {
        return <div>
            當前共有{this.cardDivs.length}個卡片
        </div>
    })

    @action
    addCardDivHtmlContainer(container: HTMLElement) {
        let cardDiv = new CardListDivModel(container);
        let cardData = this.getCardData(cardDiv.card?.cardId);
        if (cardData){
            cardDiv.SetCardData(cardData);
            cardDiv.state.end_point = this.settings.end_point;
        }
        this.cardDivs.push(cardDiv);
    }

    initCardDivController() {
        // initialize ALL cardDivs
    }

    initCardFilterTool = () => (
        <>
            <CardFilterTool cardDivs={this.cardDivs} />
        </>
    )

    renderMain = () => (
        <>
            <this.CurrentCardList />
        </>
    )

    getCardData = (cardId: number | undefined): Card | null => {
        let cards = this.settings.cards;
        let cardData = null;
        each(cards, (_, card) => {
            if(card.id == cardId) {
                cardData = card;
                return false;
            }
        })
        return cardData;
    }

    readonly fetchAllCardDiv = () => {
        eachNewBody('.card-list--div', (_, el) => {
            this.addCardDivHtmlContainer(el)
        });
        this.initCardDivController();
    }
}