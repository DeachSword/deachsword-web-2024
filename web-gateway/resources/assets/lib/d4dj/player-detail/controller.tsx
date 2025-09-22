import { ChartClearInfo, MusicData, PlayerDetailExtendedJson } from "interfaces/d4dj/player-detail-extended-json";
import { action, computed, makeObservable, observable } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

export interface MusicChartData {
    music: MusicData,
    charts: ChartClearInfo[]
}

export enum ChartViewFilterType {
    None,
    AP = 1,
    AG = 2,
    NOT_AP = 10,
    NOT_AG = 11,
}

export enum ChartViewDiffType {
    None,
    MA = 15
}

interface State {
    chart_view: {
        filter: {
            type: ChartViewFilterType,
            diff: ChartViewDiffType,
        }
    }
}

export default class Controller {
    @observable state: State;
    @observable settings: PlayerDetailExtendedJson;

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {
                chart_view: {
                    filter: {
                        type: ChartViewFilterType.None,
                        diff: ChartViewDiffType.None,
                    }
                }
            };
        }
        const _settings = parseJson<PlayerDetailExtendedJson>('json-player-detail');

        this.state = state;
        this.settings = _settings
        setI18n(this.settings.i18n)
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @computed
    get Player(){
        return this.settings.player;
    }

    @computed
    get MusicData(){
        return this.settings.music_data;
    }

    @computed
    get MusicChartData(){
        let mcd: MusicChartData[] = [];
        if(this.Player.chartClearInfo){
            Object.values(this.Player.chartClearInfo).map((cci) => {
                let mdi = mcd.findIndex(m => {
                    return m.music.id === cci.music_id;
                });
                if(mdi < 0) {
                    let m = this.GetMusicDataById(cci.music_id);
                    if(m){
                        mcd.push({
                            music: m,
                            charts: [cci]
                        });
                    }
                }else{
                    mcd[mdi].charts.push(cci)
                }
            });
        }
        return mcd;
    }

    GetMusicDataById(musicId: number){
        return this.settings.music_data.find(m => {
            return m.id === musicId;
        });
    }

    @computed
    get AllMusics() {
        return this.settings.ext.all_music.musics;
    }

    @computed
    get AllMusicIds() {
        return this.settings.ext.all_music.musicIds;
    }

    @computed
    get ChartViewFilterType() {
        return this.state.chart_view.filter.type;
    }

    @computed
    get ChartViewFilterDiff() {
        return this.state.chart_view.filter.diff;
    }

    GetAllChartIdsByGroup(group: string) {
        if (group in this.settings.ext.all_music.chartIdsByGroup) {
            return this.settings.ext.all_music.chartIdsByGroup[group];
        }
        return [];
    }

    GetSelfChartIdsByGroup(group: string, claerRankGroup: number) {
        let mcd: number[] = [];
        const all = this.GetAllChartIdsByGroup(group);
        if(this.Player.chartClearInfo){
            Object.values(this.Player.chartClearInfo).map((cci) => {
                if (!all.includes(cci.id)) return;
                if (cci.difficulty == Number(group) && cci.clear_rank >= claerRankGroup) {
                    mcd.push(cci.id)
                }
            });
        }
        return mcd;
    }

    @action
    SetChartViewFilterType(value: string) {
        this.state.chart_view.filter.type = Number(value) as ChartViewFilterType;
    }

    @action
    SetChartViewDiffType(value: string) {
        this.state.chart_view.filter.diff = Number(value) as ChartViewDiffType;
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}