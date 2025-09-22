import { ThemeProvider } from "@mui/material";
import FavoriteBtn from "components/d4dj/favorite-btn";
import { CharaFavResp } from "interfaces/d4dj/api-resp";
import { CharaExtendedJson, CharaFavInfo } from "interfaces/d4dj/chara-list-extended-json";
import { action, makeObservable, observable, runInAction } from "mobx";
import { aroute, onXhrError } from "utils/ajax";
import { darkTheme } from "utils/common";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

import * as React from "react";
import * as ReactDOM from "react-dom";

interface State {
    fav_info: CharaFavInfo,
    settings: CharaExtendedJson
}

export default class Controller {
    @observable state: State;
    @observable favouriteDivs: { [key: string]: HTMLElement } = {};
    @observable private favCharaXhr: JQuery.jqXHR<ApiResp<CharaFavResp>> | null = null;

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            const _settings = parseJson<CharaExtendedJson>('json-character-list');

            state = {
                fav_info: _settings.fav_data,
                settings: _settings
            };
        }
        setI18n(state.settings.i18n)

        this.state = state;
        this.InitAllChara();
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    private InitAllChara() {
        $(this.newBody).find("[id^='characters-']")
            .filter((_, el) => {
                const match = el.id.match(/characters-[0-9]+-favourite/)
                return (match && match.length > 0) ? true : false;
            })
            .each((_, el) => {
                const _id = el.id.match(/characters-([0-9]+)-favourite/)![1]
                this.favouriteDivs[_id] = el
                if (this.state.fav_info.can_fav) {
                    ReactDOM.render(this.renderFavBtnByCharaId(_id), el);
                }
            })
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };

    GetFavUrl4CharaId = (chara_id: string) => {
        return aroute(this.state.settings.end_point, 'api.characters.fav', {
            charaId: chara_id
        })
    }

    get FavCount() {
        return this.state.fav_info.fav_count
    }

    get CanFav() {
        return this.state.fav_info.can_fav
    }

    get FavSelf() {
        return this.state.fav_info.fav_self
    }

    is_fav(charaId: string) {
        return this.FavSelf.includes(charaId)
    }

    fav_count(charaId: string) {
        return charaId in this.FavCount ? this.FavCount[charaId] : 0
    }


    renderFavBtnByCharaId = (charaId: string) => {
        return (
            <ThemeProvider theme={darkTheme} >
                <FavoriteBtn favCount={this.fav_count(charaId)} canFav={this.state.fav_info.can_fav} isFav={this.is_fav(charaId)} onClick={(btn: FavoriteBtn) => this.favCharaById(btn, charaId)} />
            </ThemeProvider>
        )
    }

    @action
    private favCharaById = (favBtn: FavoriteBtn, charaId: string) => {
        if (this.favCharaXhr != null) return;

        this.favCharaXhr = $.ajax(this.GetFavUrl4CharaId(charaId), {
            data: {
                action: this.is_fav(charaId) ? 'unfavourite' : 'favourite'
            },
            method: 'POST',
        });

        this.favCharaXhr.done((res) => runInAction(() => {
            let is_fav = this.is_fav(charaId)
            if (is_fav) {
                const index = this.state.fav_info.fav_self.indexOf(charaId);
                this.state.fav_info.fav_self.splice(index, 1);
            } else {
                this.state.fav_info.fav_self.push(charaId)
            }
            this.state.fav_info.fav_count[charaId] = res.result.favouriteCount
            favBtn.setState({
                is_fav: !is_fav,
                fav_count: this.fav_count(charaId),
            })
        })).fail(
            (xhr, status) => onXhrError(xhr, status)
        ).always(action(() => {
            this.favCharaXhr = null;
        }));
    }
}