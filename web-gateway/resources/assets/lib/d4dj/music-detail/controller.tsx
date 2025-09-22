import { MusicDetailExtendedJson } from "interfaces/d4dj/music-detail-extended-json";
import { action, computed, makeObservable, observable, set } from "mobx";
import { aroute } from "utils/ajax";
import { setD4Region } from "utils/d4dj";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";


interface State {
    chartView: {
        currIndex: number;
    },
    chartRanking: {
        currIndex: number;
        orderBy: number;
        orderType: 'asc' | 'desc'
    }
}

export default class Controller {
    @observable state: State;
    @observable settings: MusicDetailExtendedJson;

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {
                chartView: {
                    currIndex: 0
                },
                chartRanking: {
                    currIndex: 0,
                    orderBy: 1,  // score
                    orderType: 'asc'
                }
            };
        }
        const _settings = parseJson<MusicDetailExtendedJson>('json-music-detail');

        this.state = state;
        this.settings=_settings
        setD4Region(this.settings.common.region)
        setI18n(this.settings.i18n)
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @computed
    get Music() {
        return this.settings.music;
    }

    @computed
    get ChartViewIndex() {
        return this.state.chartView.currIndex;
    }

    @computed
    get Charts() {
        return this.settings.music.charts;
    }

    @computed
    get ChartRankingIndex() {
        return this.state.chartRanking.currIndex;
    }

    @computed
    get ChartRankingOrderBy() {
        return this.state.chartRanking.orderBy;
    }

    @action
    SetChartRankingOrderBy(newSeq: number) {
        this.state.chartRanking.orderBy = newSeq;
    }

    @action
    SetChartRankingOrder(asc: 'asc' | 'desc') {
        this.state.chartRanking.orderType = asc;
    }

    @computed
    get ChartRankingOrderType() {
        return this.state.chartRanking.orderType;
    }

    @computed
    get YouTubeRefs() {
        return this.settings.youtube_refs;
    }

    @computed
    get ClearInfo() {
        return this.settings.clear_info;
    }

    getChartViewImgByDifficulty(diff: number) {
        return aroute(this.settings.end_point, 'img.chart-view', {
            musicId: this.Music.id,
            diff: diff,
            version: this.Music.chartVer
        });
    }

    GetYtRefByKey(diff: string) {
        return this.YouTubeRefs ? this.YouTubeRefs[diff] : undefined;
    }

    @action
    onChartViewIndexChanged(index: number) {
        this.state.chartView.currIndex = index;
    }

    @action
    onChartRankingIndexChanged(index: number) {
        this.state.chartRanking.currIndex = index;
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}