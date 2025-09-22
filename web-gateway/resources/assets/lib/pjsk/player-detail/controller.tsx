import { MusicDiffType, MusicRank, PlayerDetailExtendedJson, PlayerMusicResult } from "interfaces/PJSK/player-detail-extended-json";
import { action, computed, makeObservable, observable } from "mobx";
import { initConfigurations } from "utils/common";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

export enum ChartViewFilterType {
    None,
    AP = 1,
    FC = 2,
    NOT_AP = 10,
    NOT_FC = 11,
}

export enum ChartViewDiffType {
    None,
    EZ,
    NM,
    HR,
    EX,
    MA,
    S = 10,
    SS,
    SH = 15,
    SSH
}

interface State {
    chart_view: {
        filter: {
            type: ChartViewFilterType,
            diff: ChartViewDiffType,
        }
    },
    custom_profile: {
        seq: number,
    }
}

export default class Controller {
    @observable state: State;
    @observable settings: PlayerDetailExtendedJson;

    constructor(private container: HTMLElement, newBody: HTMLElement) {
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
                },
                custom_profile: {
                    seq: -1,
                }
            };
        }
        const _settings = parseJson<PlayerDetailExtendedJson>('json-player-detail');

        this.state = state;
        this.settings = _settings
        setI18n(this.settings.i18n)
        initConfigurations(this.settings.config)
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @computed
    get Musics() {
        return this.settings.musics;
    }

    @computed
    get Top10Scores() {
        return this.settings.scores.t10;
    }

    @computed
    get ApScores() {
        return this.settings.scores.ap;
    }

    @computed
    get FcScores() {
        return this.settings.scores.fc;
    }

    @computed
    get ClearScores() {
        return this.settings.scores.clear;
    }

    @computed
    get RecentScores() {
        return this.settings.scores.recent;
    }

    @computed
    get AllScores() {
        return [...this.ApScores, ...this.FcScores, ...this.ClearScores];
    }

    @computed
    get ChartViewFilterType() {
        return this.state.chart_view.filter.type;
    }

    @computed
    get ChartViewFilterDiff() {
        return this.state.chart_view.filter.diff;
    }

    @computed
    get MusicData() {
        return this.settings.musics;
    }

    @computed
    get UserCustomProfileCards() {
        return this.settings.userCustomProfileCards.slice().sort(function(a, b) {
            return a.seq - b.seq;
        });;
    }

    @computed
    get UserCustomProfileSeq() {
        return this.state.custom_profile.seq;
    }

    @computed
    get MaxUserCustomProfileSeq() {
        return Math.max(...this.UserCustomProfileCards.map(o => o.seq));
    }

    @computed
    get FilterMusics() {
        let all: PlayerMusicResult[] = this.AllScores;
        all = all.filter((musicRes) => {
            switch (this.ChartViewFilterType) {
                case ChartViewFilterType.None:
                    return true;
                case ChartViewFilterType.AP:
                    return musicRes.rank == MusicRank.FP;
                case ChartViewFilterType.FC:
                    return musicRes.rank == MusicRank.FP || musicRes.rank == MusicRank.FC;
                case ChartViewFilterType.NOT_AP:
                    return musicRes.rank != MusicRank.FP;
                case ChartViewFilterType.NOT_FC:
                    return musicRes.rank != MusicRank.FP && musicRes.rank != MusicRank.FC;
                default:
                    break;
            }
            return false;
        });
        if (this.ChartViewFilterDiff !== ChartViewDiffType.None) {
            const d: MusicDiffType = ChartViewDiffType[this.ChartViewFilterDiff] as MusicDiffType;
            all = all.filter((musicRes) => {
                switch (this.ChartViewFilterDiff) {
                    case ChartViewDiffType.None:
                        return true;
                    case ChartViewDiffType.EZ:
                    case ChartViewDiffType.NM:
                    case ChartViewDiffType.HR:
                    case ChartViewDiffType.EX:
                    case ChartViewDiffType.MA:
                        if (d !== MusicDiffType.NIL) {
                            if (musicRes.diffType === d) {
                                return true;
                            }
                            return false;
                        }
                        break;
                    case ChartViewDiffType.S:
                        if (musicRes.diffType === MusicDiffType.EZ || musicRes.diffType === MusicDiffType.NM || musicRes.diffType === MusicDiffType.HR) {
                            return true;
                        }
                        return false;
                    case ChartViewDiffType.SS:
                        if (musicRes.diffType === MusicDiffType.HR || musicRes.diffType === MusicDiffType.EX || musicRes.diffType === MusicDiffType.MA) {
                            return true;
                        }
                        return false;
                    case ChartViewDiffType.SH:
                    case ChartViewDiffType.SSH:
                        let s1: MusicDiffType | undefined;
                        let s2: MusicDiffType | undefined;
                        if (this.ChartViewFilterDiff == ChartViewDiffType.SH) {
                            s1 = MusicDiffType.HR;
                            s2 = MusicDiffType.EX;
                        } else {
                            s1 = MusicDiffType.EX;
                            s2 = MusicDiffType.MA;
                        }
                        if (musicRes.diffType === s1 || musicRes.diffType === s2) {
                            return true;
                        }
                        return false;
                    default:
                        break;
                }
                return false;
            });
        }
        return all;
    }

    @computed
    get AllMusicIds() {
        var result: number[] = [];
        this.MusicData.forEach(function (o) { result.push(o.id); });
        return result;
    }

    @action
    SetChartViewFilterType(value: string) {
        this.state.chart_view.filter.type = Number(value) as ChartViewFilterType;
    }

    @action
    SetChartViewDiffType(value: string) {
        this.state.chart_view.filter.diff = Number(value) as ChartViewDiffType;
    }

    @action
    SetCustomProfileSeq(value: number) {
        this.state.custom_profile.seq = Number(value);
    }

    GetMusicDataById(musicId: number) {
        return this.MusicData.find(m => {
            return m.id === musicId;
        });
    }

    GroupByMusic(musicDatas: PlayerMusicResult[]) {
        type GroupByDetailSettings = {
            FilterInc: number[];
            FilterExc: number[];
        }
        type GroupByDetail = {
            EZ?: PlayerMusicResult;
            NM?: PlayerMusicResult;
            HR?: PlayerMusicResult;
            EX?: PlayerMusicResult;
            MA?: PlayerMusicResult;
            SETTING?: GroupByDetailSettings
        }
        let groupBy: { [key: number]: GroupByDetail } = {};
        const isReverse = this.ChartViewFilterType == ChartViewFilterType.NOT_AP || this.ChartViewFilterType == ChartViewFilterType.NOT_FC
        for (let idx = 0; idx < musicDatas.length; idx++) {
            const md = musicDatas[idx];
            if (!groupBy.hasOwnProperty(md.musicId)) {
                groupBy[md.musicId] = {
                    SETTING: {
                        FilterInc: [],
                        FilterExc: []
                    }
                };
            }
            switch (md.diffType) {
                case MusicDiffType.EZ:
                    groupBy[md.musicId].EZ = md;
                    break;
                case MusicDiffType.NM:
                    groupBy[md.musicId].NM = md;
                    break;
                case MusicDiffType.HR:
                    groupBy[md.musicId].HR = md;
                    break;
                case MusicDiffType.EX:
                    groupBy[md.musicId].EX = md;
                    break;
                case MusicDiffType.MA:
                    groupBy[md.musicId].MA = md;
                    break;
                default:
                    continue;
            }
            if (this.ChartViewFilterType != ChartViewFilterType.None) {
                if (isReverse) {
                    groupBy[md.musicId].SETTING?.FilterExc.push(md.id)
                } else {
                    groupBy[md.musicId].SETTING?.FilterInc.push(md.id)
                }
            }
        }
        if (this.ChartViewFilterDiff !== ChartViewDiffType.None) {
            // DiffType 不是 None時
            // 刪除不必要的資料集
            Object.entries(groupBy).forEach(
                ([mk, detail]) => {
                    const musicId: number = +mk;
                    switch (this.ChartViewFilterDiff) {
                        case ChartViewDiffType.EZ:
                        case ChartViewDiffType.NM:
                        case ChartViewDiffType.HR:
                        case ChartViewDiffType.EX:
                        case ChartViewDiffType.MA:
                            let d: MusicDiffType = ChartViewDiffType[this.ChartViewFilterDiff] as MusicDiffType;
                            if (d !== MusicDiffType.NIL) {
                                if (isReverse) {
                                    if (detail.hasOwnProperty(d)) {
                                        if (detail.SETTING?.FilterInc.includes(detail[d]!.id)) {
                                            delete groupBy[musicId]
                                        }
                                    } else {
                                        delete groupBy[musicId];
                                    }
                                } else {
                                    if (detail[d] === undefined) delete groupBy[musicId];
                                }
                            }
                            break;
                        case ChartViewDiffType.S:
                            let s01 = detail.EZ;
                            let s02 = detail.NM;
                            let s03 = detail.HR;
                            if (s01 === undefined && s02 === undefined && s03 === undefined) {
                                if (!isReverse) delete groupBy[musicId]
                            } else {
                                if (s01 && s02 && s03) {
                                    if (isReverse) {
                                        if (groupBy[musicId].SETTING?.FilterInc.includes(s01?.id) && groupBy[musicId].SETTING?.FilterInc.includes(s02?.id) && groupBy[musicId].SETTING?.FilterInc.includes(s03?.id)) {
                                            delete groupBy[musicId]
                                        }
                                    } else if (this.ChartViewFilterType != ChartViewFilterType.None) {
                                        if (!groupBy[musicId].SETTING?.FilterInc.includes(s01?.id) || !groupBy[musicId].SETTING?.FilterInc.includes(s02?.id) || !groupBy[musicId].SETTING?.FilterInc.includes(s03?.id)) {
                                            delete groupBy[musicId];
                                        }
                                    }
                                } else {
                                    if (isReverse) {
                                    } else if (this.ChartViewFilterType != ChartViewFilterType.None) {
                                        delete groupBy[musicId];
                                    }
                                }
                            }
                            break;
                        case ChartViewDiffType.SH:
                        case ChartViewDiffType.SSH:
                            let s1: PlayerMusicResult | undefined;
                            let s2: PlayerMusicResult | undefined;
                            if (this.ChartViewFilterDiff == ChartViewDiffType.SH) {
                                s1 = detail.HR;
                                s2 = detail.EX;
                            } else {
                                s1 = detail.EX;
                                s2 = detail.MA;
                            }
                            if (s1 === undefined && s2 === undefined) {
                                if (!isReverse) delete groupBy[musicId]
                            } else {
                                if (s1 && s2) {
                                    if (isReverse) {
                                        if (groupBy[musicId].SETTING?.FilterInc.includes(s1?.id) && groupBy[musicId].SETTING?.FilterInc.includes(s2?.id)) {
                                            delete groupBy[musicId]
                                        }
                                    } else if (this.ChartViewFilterType != ChartViewFilterType.None) {
                                        if (!groupBy[musicId].SETTING?.FilterInc.includes(s1?.id) || !groupBy[musicId].SETTING?.FilterInc.includes(s2?.id)) {
                                            delete groupBy[musicId];
                                        }
                                    }
                                } else {
                                    if (isReverse) {
                                    } else if (this.ChartViewFilterType != ChartViewFilterType.None) {
                                        delete groupBy[musicId];
                                    }
                                }
                            }
                            break;
                        default:
                            break;
                    }
                }
            );
        } else {
            for (let idx = 0; idx < this.AllScores.length; idx++) {
                const md = this.AllScores[idx];
                if (groupBy.hasOwnProperty(md.musicId)) {
                    // 補齊資料
                    if (md.diffType == MusicDiffType.NIL) continue;
                    if (!groupBy[md.musicId].hasOwnProperty(md.diffType)) {
                        groupBy[md.musicId][md.diffType] = md;
                        if (this.ChartViewFilterType != ChartViewFilterType.None) {
                            if (isReverse) {
                                groupBy[md.musicId].SETTING?.FilterInc.push(md.id)
                            } else {
                                groupBy[md.musicId].SETTING?.FilterExc.push(md.id)
                            }
                        }
                    }
                }
            }
        }
        /*
        */
        return groupBy
    }


    GroupByMusicV2(musicDatas: PlayerMusicResult[]) {
        type GroupByDetailSettings = {
            FilterInc: number[];
            FilterExc: number[];
        }
        type GroupByDetail = {
            EZ?: PlayerMusicResult;
            NM?: PlayerMusicResult;
            HR?: PlayerMusicResult;
            EX?: PlayerMusicResult;
            MA?: PlayerMusicResult;
            SETTING?: GroupByDetailSettings
        }
        let groupBy: { [key: number]: GroupByDetail } = {};
        const isReverse = this.ChartViewFilterType == ChartViewFilterType.NOT_AP || this.ChartViewFilterType == ChartViewFilterType.NOT_FC
        for (let idx = 0; idx < musicDatas.length, idx++;) {
            const md = musicDatas[idx];
            console.log(md);
            if (!groupBy.hasOwnProperty(md.musicId)) {
                groupBy[md.musicId] = {
                    SETTING: {
                        FilterInc: [],
                        FilterExc: []
                    }
                };
                console.log('ADD', md.musicId);
            }
            switch (md.diffType) {
                case MusicDiffType.EZ:
                    groupBy[md.musicId].EZ = md;
                    break;
                case MusicDiffType.NM:
                    groupBy[md.musicId].NM = md;
                    break;
                case MusicDiffType.HR:
                    groupBy[md.musicId].HR = md;
                    break;
                case MusicDiffType.EX:
                    groupBy[md.musicId].EX = md;
                    break;
                case MusicDiffType.MA:
                    groupBy[md.musicId].MA = md;
                    break;
                default:
                    continue;
            }
            if (this.ChartViewFilterType != ChartViewFilterType.None) {
                if (isReverse) {
                    groupBy[md.musicId].SETTING?.FilterExc.push(md.id)
                } else {
                    groupBy[md.musicId].SETTING?.FilterInc.push(md.id)
                }
            }
        }
        console.log(groupBy);
        if (isReverse) {
            // 補齊資料
            const diffKeys = this.AllMusicIds.filter((x) => { return !Object.keys(groupBy).includes(x.toString()) })

            diffKeys.forEach(mid => {
                groupBy[mid] = {
                    SETTING: {
                        FilterInc: [],
                        FilterExc: []
                    }
                };
            });
        }
        console.log(groupBy);
        if (this.ChartViewFilterDiff !== ChartViewDiffType.None) {
            // 刪除不必要的資料集
            Object.entries(groupBy).forEach(
                ([mk, detail]) => {
                    const musicId: number = +mk;
                    switch (this.ChartViewFilterDiff) {
                        case ChartViewDiffType.EZ:
                        case ChartViewDiffType.NM:
                        case ChartViewDiffType.HR:
                        case ChartViewDiffType.EX:
                        case ChartViewDiffType.MA:
                            let d: MusicDiffType = ChartViewDiffType[this.ChartViewFilterDiff] as MusicDiffType;
                            if (d !== MusicDiffType.NIL) {
                                if (isReverse) {
                                    if (detail.hasOwnProperty(d)) {
                                        if (detail.SETTING?.FilterInc.includes(detail[d]!.id)) {
                                            delete groupBy[musicId]
                                        }
                                    }
                                } else {
                                    if (detail[d] === undefined) delete groupBy[musicId];
                                }
                            }
                            break;
                        /* case ChartViewDiffType.NM:
                             if (detail.NM === undefined && !isReverse) {
                                 delete groupBy[musicId]
                             }
                             break;
                         case ChartViewDiffType.HR:
                             if (detail.HR === undefined && !isReverse) {
                                 delete groupBy[musicId]
                             } else {
                                 if (detail.HR && isReverse) {
                                     if (groupBy[musicId].SETTING?.FilterInc.includes(detail.HR?.id)) {
                                         delete groupBy[musicId]
                                     }
                                 }
                             }
                             break;
                         case ChartViewDiffType.EX:
                             if (detail.EX === undefined && !isReverse) {
                                 delete groupBy[musicId]
                             } else {
                                 if (detail.EX && isReverse) {
                                     if (groupBy[musicId].SETTING?.FilterInc.includes(detail.EX?.id)) {
                                         delete groupBy[musicId]
                                     }
                                 }
                             }
                             break;
                         case ChartViewDiffType.MA:
                             if (detail.MA === undefined && !isReverse) {
                                 delete groupBy[musicId]
                             }
                             break;*/
                        case ChartViewDiffType.SH:
                            if (detail.HR === undefined && detail.EX === undefined) {
                                delete groupBy[musicId]
                            } else {
                                if (detail.HR && detail.EX && isReverse) {
                                    if (groupBy[musicId].SETTING?.FilterInc.includes(detail.HR?.id) && groupBy[musicId].SETTING?.FilterInc.includes(detail.EX?.id)) {
                                        delete groupBy[musicId]
                                    }

                                }
                            }
                            break;
                        case ChartViewDiffType.SSH:
                            if (detail.EX === undefined && detail.MA === undefined) {
                                delete groupBy[musicId]
                            } else {
                                if (detail.EX && detail.MA && isReverse) {
                                    if (groupBy[musicId].SETTING?.FilterInc.includes(detail.EX?.id) && groupBy[musicId].SETTING?.FilterInc.includes(detail.MA?.id)) {
                                        delete groupBy[musicId]
                                    }

                                }
                            }
                            break;
                        default:
                            break;
                    }
                }
            );
        }
        for (let idx = 0; idx < this.AllScores.length, idx++;) {
            const md = this.AllScores[idx];
            if (groupBy.hasOwnProperty(md.musicId)) {
                // 補齊資料
                if (md.diffType == MusicDiffType.NIL) continue;
                if (!groupBy[md.musicId].hasOwnProperty(md.diffType)) {
                    groupBy[md.musicId][md.diffType] = md;
                    if (this.ChartViewFilterType != ChartViewFilterType.None) {
                        if (isReverse) {
                            groupBy[md.musicId].SETTING?.FilterInc.push(md.id)
                        } else {
                            groupBy[md.musicId].SETTING?.FilterExc.push(md.id)
                        }
                    }
                }
            }
        }
        return groupBy
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}