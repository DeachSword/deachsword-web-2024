import { Avatar, List, ListItem, styled, ListItemIcon, ListItemText, listItemTextClasses, Button, Grid } from "@mui/material";
import FavoriteBtn from "components/d4dj/favorite-btn";
import { CardFavResp } from "interfaces/d4dj/api-resp";
import { Card } from "interfaces/d4dj/card-list-extended-json";
import { each } from "jquery";
import { action, computed, makeObservable, observable, runInAction } from "mobx";
import { observer } from "mobx-react";
import { createReactRootByEl } from "models/common";
import * as React from "react";
import { aroute, onXhrError } from "utils/ajax";
import CardModel from "./card-model";

import InfoIcon from '@mui/icons-material/Info';
import { tran4ds } from "utils/i18n";

export const ListItemText4CardAbility = styled(ListItemText)(({ }) => ({
    [`&.Heart .${listItemTextClasses.primary}`]: {
        color: '#ff6e6e',
    },
    [`&.Technical .${listItemTextClasses.primary}`]: {
        color: '#3d5ab9',
    },
    [`&.Physical .${listItemTextClasses.primary}`]: {
        color: '#a9a93a',
    },
    [`&.Total .${listItemTextClasses.primary}`]: {
        color: '#4f9bb5',
    },
    [`& .${listItemTextClasses.secondary}`]: {
        color: '#fff',
    }
}));

export const Avatar4CardAbility = styled(Avatar)(({ }) => ({
    borderRadius: 0,
    height: '66px',
    width: '66px',
}));

interface CardAbilitysDisplay {
    heart: boolean;
    technical: boolean;
    physical: boolean;
    total: boolean;
}

interface CardDivState {
    abilities: CardAbilitys,
    abilities_display: CardAbilitysDisplay
    card: Card | undefined,
    end_point: { [key: string]: string }
}

interface CardAbilitys {
    heart: number;
    technical: number;
    physical: number;
    total: number;
}

enum CardAbilityType {
    None,
    Heart,
    Technical,
    Physical,
    Total = 20,
}

export default class CardListDivModel {
    @observable state: CardDivState;
    card: CardModel | null = null;
    @observable private favCardXhr: JQuery.jqXHR<ApiResp<CardFavResp>> | null = null;


    constructor(private container: HTMLElement) {
        let state: CardDivState | null = null;
        let needInit = false;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (CardDivState | null);
        } catch {
            // Do nothing if failed parsing.
        }
        if (state == null) {
            needInit = true;
            state = {
                abilities: {
                    heart: 0,
                    technical: 0,
                    physical: 0,
                    total: 0
                },
                abilities_display: {
                    heart: false,
                    physical: false,
                    technical: false,
                    total: false,
                },
                card: undefined,
                end_point: {}
            }
        }
        this.state = state;
        this.initCard();
        this.initCardAbility(needInit);
        // all done...
        this.initCardBody();
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    initCard = () => {
        console.log('init card...');

        $(this.container).find(".card--div").each((i, d) => {
            let card = new CardModel(d);
            this.card = card;
        })
    }

    initCardAbility = (needInit: boolean) => {
        const abilities = {
            'h': CardAbilityType.Heart,
            't': CardAbilityType.Technical,
            'p': CardAbilityType.Physical,
        };
        if (!needInit) return;
        each(abilities, (ak, av) => {
            $(this.container).find(`.card-list--div-body_info--a-${ak}`).each((i, d) => {
                let _val = Number($(d).text());
                this.SetCardAbility(av, _val);
            })
        })
    }

    CurrentCardAbility = observer(() => {
        const abilities: [string, CardAbilityType, string, string, boolean][] = [
            ['Heart', CardAbilityType.Heart, "/db/d4dj/images/ab/_/Icon_Status_Heart.png", "invert(48%) sepia(39%) saturate(1856%) hue-rotate(324deg) brightness(120%) contrast(103%);", this.state.abilities_display.heart],
            ['Technical', CardAbilityType.Technical, "/db/d4dj/images/ab/_/Icon_Status_Technique.png", "invert(33%) sepia(8%) saturate(6329%) hue-rotate(194deg) brightness(102%) contrast(94%);", this.state.abilities_display.technical],
            ['Physical', CardAbilityType.Physical, "/db/d4dj/images/ab/_/Icon_Status_Physical.png", "invert(74%) sepia(23%) saturate(1152%) hue-rotate(19deg) brightness(86%) contrast(79%);", this.state.abilities_display.physical],
            ['Total', CardAbilityType.Total, "/db/d4dj/images/ab/_/Icon_Status_Total.png", "invert(58%) sepia(51%) saturate(396%) hue-rotate(149deg) brightness(86%) contrast(93%);", this.state.abilities_display.total]
        ]
        return <List disablePadding>
            {abilities.map((row, _) => (
                row[4] ? (<ListItem disablePadding>
                    <ListItemIcon>
                        <Avatar4CardAbility
                            srcSet={row[2] ?? ""}
                            sx={{ filter: row[3] }}
                        />
                    </ListItemIcon>
                    <ListItemText4CardAbility
                        className={row[0]}
                        primary={row[0]}
                        secondary={this.GetCardAbility(row[1])} />
                </ListItem>) : null
            ))
            }
        </List >
    })

    CurrentCardBody = observer(() => (
        <div>
            <this.CurrentCardAbility />
            {this.state.card ? (
                <Grid
                    container
                    direction="row"
                    justifyContent="flex-start"
                    alignItems="center"
                    spacing={1}>
                    <Grid item>
                        <FavoriteBtn favCount={this.state.card.fav_count ?? 0} canFav={this.state.card.can_fav ?? false} isFav={this.state.card.is_fav ?? false} onClick={this.favCurrCard} />

                    </Grid>
                    <Grid item>
                        <Button
                            variant="outlined"
                            startIcon={<InfoIcon />}
                            href={
                                aroute(
                                    this.state.end_point, 'cards.detail', {
                                    cardId: this.state.card.id
                                })
                            }>
                            {tran4ds('card_link2detail')}
                        </Button>
                    </Grid>
                </Grid>) : null}
        </div >
    ))

    initCardBody = () => {
        $(this.container).find(".card-list--div-body_info").each((_, d) => {
            createReactRootByEl(d, this.initRender())
        })
    }

    initRender = () => {
        return <this.CurrentCardBody />
    }

    GetCardAbility(type: CardAbilityType): number {
        switch (type) {
            case CardAbilityType.Heart:
                return this.state.abilities.heart;
            case CardAbilityType.Technical:
                return this.state.abilities.technical;
            case CardAbilityType.Physical:
                return this.state.abilities.physical;
            case CardAbilityType.Total:
                return (this.GetCardAbility(CardAbilityType.Heart) + this.GetCardAbility(CardAbilityType.Technical) + this.GetCardAbility(CardAbilityType.Physical));
        }
        return 0;
    }

    @action
    SetCardData(data: Card) {
        this.state.card = data;
    }

    @action
    SetCardAbility(type: CardAbilityType, newVal: number) {
        switch (type) {
            case CardAbilityType.Heart:
                this.state.abilities.heart = newVal;
                break;
            case CardAbilityType.Technical:
                this.state.abilities.technical = newVal;
                break;
            case CardAbilityType.Physical:
                this.state.abilities.physical = newVal;
                break;
        }
    }

    @action
    SetCardAbilityDisplay(type: CardAbilityType, display: boolean) {
        switch (type) {
            case CardAbilityType.Heart:
                this.state.abilities_display.heart = display;
                break;
            case CardAbilityType.Technical:
                this.state.abilities_display.technical = display;
                break;
            case CardAbilityType.Physical:
                this.state.abilities_display.physical = display;
                break;
            case CardAbilityType.Total:
                this.state.abilities_display.total = display;
                break;
        }
    }

    @action
    SetCardAbilityDisplayV2(display: CardAbilitysDisplay) {
        this.state.abilities_display = display;
    }

    Hide() {
        // $(this.container).parent().hide(250);
        $(this.container).parent().css("display", "none");
    }

    Show() {
        // $(this.container).parent().show(250);
        $(this.container).parent().css("display", "inherit");
    }

    @computed
    get IsShow() {
        return $(this.container).parent().is(":visible");
    }

    Order(index: number) {
        $(this.container).parent().css('order', index);
    }

    @computed
    get favoriteCount() {
        if (this.state.card) {
            return this.state.card.fav_count;
        }
        return 0;
    }

    @action
    private favCurrCard = (favBtn: FavoriteBtn) => {
        if (this.favCardXhr != null) return;
        if (this.state.card === undefined) return;

        this.favCardXhr = $.ajax(
            aroute(this.state.end_point, 'api.cards.fav', {
                cardId: this.state.card.id
            }), {
            data: {
                action: this.state.card.is_fav ? 'unfavourite' : 'favourite'
            },
            method: 'POST',
        });

        this.favCardXhr.done((res) => runInAction(() => {
            if (this.state.card === undefined) return false;
            this.state.card.is_fav = !this.state.card.is_fav
            this.state.card.fav_count = res.result.favouriteCount
            favBtn.setState({
                is_fav: this.state.card.is_fav,
                fav_count: this.state.card.fav_count,
            })
        })).fail(
            (xhr, status) => onXhrError(xhr, status)
        ).always(action(() => {
            this.favCardXhr = null;
        }));
    }

    destroy() {
        this.saveState();
        $(document).off('turbolinks:before-cache', this.saveState);
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}

export { CardAbilityType, CardAbilitysDisplay };