import { GetGuildRankingResp, GetRankingResp, MainBattleLog } from "interfaces/soa/api-get-ranking";
import { GvgRankingExtendedJson } from "interfaces/soa/gvg-ranking-extended-json";
import { action, computed, makeObservable, observable, runInAction } from "mobx";
import DsEncryptionV2 from "models/ds/DsEncryptionV2";
import { aroute, onXhrError } from "utils/ajax";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import {
    GridPaginationModel, GridPagination
} from '@mui/x-data-grid';
import MuiPagination from '@mui/material/Pagination';
import React from "react";
import { TablePaginationProps } from "@mui/material";
import { Thermostat } from "@mui/icons-material";
import { checkIsLogin } from "utils/common";

export enum GetRankingStatus {
    None,
    Get,
    Resp,
    StdGet = 10,
    Error = 20
}

interface RankingViewState {
    curr_tab: number;
    order_by: number;
    sort_type: 'asc' | 'desc';
    guild_view: boolean;
    guild_id: number | null;
    curr_guild: GetGuildRankingResp | null;
    curr_guild_idx: number;
    guild_main_battle_logs: number[];
    max_guild_idx: number;
}

interface State {
    ranking_view: RankingViewState;
    settings: GvgRankingExtendedJson;
    ranking_data: GetRankingResp | null;
    dearPop: boolean;
}

export default class Controller {
    @observable state: State;
    @observable private DsEncV2: DsEncryptionV2;
    @observable private getRankingsXhr: JQuery.jqXHR<Blob> | null = null;
    @observable private getRankingsStatus: GetRankingStatus = GetRankingStatus.None;
    @observable private getGuildRankingsStatus: GetRankingStatus = GetRankingStatus.None;
    @observable private getGuildRankingsXhr: JQuery.jqXHR<Blob> | null = null;

    // cache
    @observable private _gvgRankings: { [key: string]: GetRankingResp } = {};
    @observable private _guildRankings: { [key: string]: GetGuildRankingResp } = {};
    @observable private _mainBattle: MainBattleLog[] | undefined;
    @observable private _gvgRankingsPage: { [key: string]: number } = {};

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            const _settings = parseJson<GvgRankingExtendedJson>('json-gvg-ranking');

            state = {
                ranking_view: {
                    curr_tab: 0,
                    order_by: 0,
                    sort_type: 'asc',
                    guild_view: false,
                    guild_id: null,
                    curr_guild: null,
                    curr_guild_idx: 1,
                    max_guild_idx: 1,
                    guild_main_battle_logs: []
                },
                settings: _settings,
                ranking_data: null,
                dearPop: false
            };
        }
        setI18n(state.settings.i18n)

        this.state = state;
        this.DsEncV2 = new DsEncryptionV2(() => {
            this.ReqGvgRankings();
        });

        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @action
    SetRankingViewOrderBy = (newVal: number) => {
        this.state.ranking_view.order_by = newVal;
    }

    @action
    SetRankingViewSortType = (newVal: RankingViewState["sort_type"]) => {
        this.state.ranking_view.sort_type = newVal;
    }

    @action
    onRankingViewTabChanged = (newVal: number) => {
        this.ReqGvgRankings(newVal === 0 ? -1 : newVal);
        this.state.ranking_view.curr_tab = newVal;
    }

    @action
    ReqGvgRankings = (leagueId: number = -1, offset: number = 0, initBt: boolean = true) => {
        this.GetRankingsAsync(leagueId === 0 ? -1 : leagueId, offset, initBt);
    }

    @action
    ReqGuildRankings = (guildId: number) => {
        // this.state.ranking_view.curr_tab = newVal;
        this.state.ranking_view.guild_view = true;
        this.state.ranking_view.guild_id = guildId;
        this.state.ranking_view.curr_guild_idx = 1;
        this.GetGuildRankingsAsync(guildId);
    }

    @action
    CloseGuildRankings = () => {
        this.state.ranking_view.curr_guild = null;
        this.state.ranking_view.guild_id = null;
        this.state.ranking_view.guild_view = false;
    }

    @action
    onGuildRankingsIndexChanged = (_e: any, newVal: number) => {
        if (this.state.ranking_view.guild_id) {
            if (this.state.ranking_view.curr_guild_idx == newVal) return;
            this.state.ranking_view.curr_guild_idx = newVal;
            this.GetGuildRankingsAsync(this.state.ranking_view.guild_id, this.state.ranking_view.curr_guild_idx - 1);
        }
    }

    @action
    switchMainBattleLog = (id: number) => {
        if (!this.isOpenMainBattleLog(id)) {
            this.state.ranking_view.guild_main_battle_logs.push(id);
        } else {
            const index = this.state.ranking_view.guild_main_battle_logs.indexOf(id);
            if (index > -1) {
                this.state.ranking_view.guild_main_battle_logs.splice(index, 1);
            }
        }
    }

    @action
    onRankingPaginationChange = (newPaginationModel: GridPaginationModel) => {
        const _k = `${this.GetRankingViewTabIndex}`;
        this._gvgRankingsPage[_k] = newPaginationModel.page;
        this.ReqGvgRankings(this.GetRankingViewTabIndex, this._gvgRankingsPage[_k], false)

    };

    @action
    CloseDearSakuraPop = () => { this.state.dearPop = false }

    @computed
    get GetRankingViewTabIndex() { return this.state.ranking_view.curr_tab }

    @computed
    get GetRankingViewOrderBy() { return this.state.ranking_view.order_by }

    @computed
    get GetRankingViewSortType() { return this.state.ranking_view.sort_type }

    @computed
    get GetRankingStatus() { return this.getRankingsStatus }

    @computed
    get GetGuildRankingStatus() { return this.getGuildRankingsStatus }

    @computed
    get CanBeFetchRankings() { return this.state.settings.data.event_unlock }

    @computed
    get IsGuildRankingReq() { return this.state.ranking_view.guild_view }

    @computed
    get CurrGuildRanking() { return this.state.ranking_view.curr_guild }

    @computed
    get GetMaxGuildIdx() { return this.state.ranking_view.max_guild_idx }

    @computed
    get CanChangeGuildIdx() { return this.getGuildRankingsXhr === null }

    @computed
    get Navigation() { return this.state.settings.data.navigation }

    @computed
    get CurrGuildMainBattleLogs() { return this.state.ranking_view.guild_main_battle_logs }

    @computed
    get GetLeagues() { return this.state.settings.data.leagues.slice().sort() }

    @computed
    get GetLeagueTabs() {
        const ls = this.GetLeagues;
        let tabs = ["ALL"];
        if (ls.length === 1) return tabs;
        for (let index = 0; index < ls.length; index++) {
            const l = ls[index];
            tabs.push(`L${l}`);
        }
        return tabs;
    }

    @computed
    get GetMainBattle() { return this._mainBattle }

    @computed
    get GetRankingPage() {
        const _k = `${this.GetRankingViewTabIndex}`;
        return this._gvgRankingsPage[_k] ?? 0
    }

    @computed
    get GetRankingPagination() {
        return {
            page: this.GetRankingPage,
            pageSize: 50
        }
    }

    @computed
    get GetRankingCount() {
        return this.state.settings.data.rankings[this.GetRankingViewTabIndex]
    }

    @computed
    get DearSakuraPop() { return this.state.dearPop }

    @computed
    get IsDearSakuraErr() { return this.state.ranking_data?.e?.code === 20 }

    @action
    private GetRankingsAsync(leagueId: number = -1, idx: number = 0, initBt: boolean = true) {
        const unitKey = `${leagueId}:${idx}`;
        if (this._gvgRankings[unitKey] !== undefined) {
            return (this.state.ranking_data = this._gvgRankings[unitKey]) && (idx === 0 ? this._mainBattle = this.state.ranking_data.mainBattleTeams : false);
        }

        const url = aroute(this.state.settings.end_point, 'api.soa-gvg.rankings', {
            eventId: this.state.settings.data.eventId!
        });
        if (this.getRankingsXhr != null) return;

        if (initBt) {
            this.getRankingsStatus = GetRankingStatus.Get
        } else {
            this.getRankingsStatus = GetRankingStatus.StdGet;
        }
        this.getRankingsXhr = $.ajax(url, {
            data: this.DsEncV2.Encode({
                leagueId: leagueId,
                idx: idx
            }),
            method: 'POST',
            contentType: 'application/octet-stream',
            processData: false,
            headers: {
                "X-DSE": this.DsEncV2.GetX_DSE,
                "X-DSCS": this.DsEncV2.GetX_DSCS,
            },
            xhrFields: { responseType: 'blob' }
        });
        this.getRankingsXhr.done((res) => runInAction(() => {
            res.arrayBuffer().then((buf) => {
                this.getRankingsStatus = GetRankingStatus.Resp;
                let resp = this.DsEncV2.Decode<GetRankingResp>(buf);
                if (resp.code == 200) {
                    if (resp.result.e && resp.result.e.code === 20) {
                        this.state.dearPop = true;
                        return false;
                    }
                    this.state.ranking_data = resp.result;
                    if (idx === 0) this._mainBattle = resp.result.mainBattleTeams;
                    this._gvgRankings[unitKey] = resp.result;
                } else {
                    this.state.ranking_data = {
                        rankings: null,
                        ext: null,
                        e: {
                            code: resp.code,
                            message: resp.message,
                            metadata: null
                        }
                    };
                }
            })

        })).fail(
            (xhr, status) => {
                onXhrError(xhr, status);
                this.getRankingsStatus = GetRankingStatus.Error;
            }
        ).always(action(() => {
            this.getRankingsXhr = null;
        }));
    }

    @action
    private GetGuildRankingsAsync(guildMid: number, idx: number = 0) {
        const unitKey = `${guildMid}:${idx}`;
        if (this._guildRankings[unitKey] !== undefined) return this.state.ranking_view.curr_guild = this._guildRankings[unitKey];
        const url = aroute(this.state.settings.end_point, 'api.soa-gvg.guild.rankings', {
            guildId: guildMid
        });
        if (this.getGuildRankingsXhr != null) return;

        this.getGuildRankingsStatus = GetRankingStatus.Get;
        this.getGuildRankingsXhr = $.ajax(url, {
            data: this.DsEncV2.Encode({
                idx: idx
            }),
            method: 'POST',
            contentType: 'application/octet-stream',
            processData: false,
            headers: {
                "X-DSE": this.DsEncV2.GetX_DSE,
                "X-DSCS": this.DsEncV2.GetX_DSCS,
            },
            xhrFields: { responseType: 'blob' }
        });
        this.getGuildRankingsXhr.done((res) => runInAction(() => {
            res.arrayBuffer().then((buf) => {
                this.getGuildRankingsStatus = GetRankingStatus.Resp;
                let resp = this.DsEncV2.Decode<GetGuildRankingResp>(buf);
                if (resp.code == 200) {
                    if (resp.result.e && resp.result.e.code === 20) {
                        this.CloseGuildRankings();
                        this.state.dearPop = true;
                        return;
                    }
                    this.state.ranking_view.curr_guild = resp.result;
                    if (resp.result.ext) {
                        this.state.ranking_view.max_guild_idx = Math.ceil(resp.result.ext.all / 10);
                    }
                    this._guildRankings[unitKey] = resp.result;
                } else {
                    $.notify({
                        message: "失敗: " + resp.message
                    }, {
                        type: 'danger'
                    })
                }
            })
        })).fail(
            (xhr, status) => {
                onXhrError(xhr, status);
            }
        ).always(action(() => {
            this.getGuildRankingsXhr = null;
        }));
    }

    isOpenMainBattleLog(id: number) {
        return this.CurrGuildMainBattleLogs.includes(id);
    }

    PaginationEx = (p: TablePaginationProps) => {
        const pageCount = Math.ceil(this.GetRankingCount / 50);
        return (
            <MuiPagination
                color="primary"
                className={p.className}
                count={pageCount}
                page={p.page + 1}
                onChange={(event, newPage) => {
                    p.onPageChange(event as any, newPage - 1);
                }}
                disabled={this.GetRankingStatus != GetRankingStatus.Resp || !checkIsLogin()}
            />
        );
    }

    RankingViewPagination = (props: any) => {
        return <GridPagination ActionsComponent={this.PaginationEx} {...props} />;
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}