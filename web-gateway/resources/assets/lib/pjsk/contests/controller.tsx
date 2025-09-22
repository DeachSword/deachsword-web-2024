import { ContestsExtendedJson,SekaiStageEnemyData,SekaiStageExtData,SekaiStageState } from "interfaces/PJSK/contests-extended-json";
import { action,computed,makeObservable,observable,runInAction } from "mobx";
import { aroute,onXhrError } from "utils/ajax";
import { initConfigurations } from "utils/common";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

interface SekaiStageEnemyDataRankExt extends SekaiStageEnemyData {
    dummy_rank?: number;
}

interface State {
    wave?: number;
}

export default class Controller {
    @observable state: State;
    @observable settings: ContestsExtendedJson;
    @observable private xhr: JQuery.jqXHR<ApiResp<SekaiStageExtData>>|null=null;

    constructor(private container: HTMLElement,newBody: HTMLElement) {
        let state: State|null=null;
        try {
            state=JSON.parse(this.container.dataset.state??'null') as (State|null);
        } catch {
            // Do nothing if failed parsing.
        }

        if(state==null) {
            state={

            };
        }

        const _settings=parseJson<ContestsExtendedJson>(this.container.dataset.src!);

        this.state=state;
        this.settings=_settings
        setI18n(this.settings.i18n)
        initConfigurations(this.settings.config)
        makeObservable(this);

        $(document).on('turbolinks:before-cache',this.saveState);
    }

    private readonly saveState=() => {
        this.container.dataset.state=JSON.stringify(this.state);
    };

    @computed
    get SState() {
        return this.settings.ssinit.sstate;
    }

    @computed
    get IsEnded() {
        return this.SState==2;
    }

    @computed
    get IsOpened() {
        return this.SState==1;
    }

    @computed
    get SSWaveDatas() {
        return this.settings.ssinit.sswaves;
    }

    @computed
    get CurrWaveSeq() {
        return this.state.wave??0;
    }

    @computed
    get CurrWaveData() {
        return this.SSWaveDatas[this.CurrWaveSeq];
    }

    @computed
    get CurrEnemyDatas(): SekaiStageEnemyDataRankExt[] {
        let sses=this.CurrWaveData.ssenemys??[];
        if(this.SState==SekaiStageState.Closed) {
            let sse2s = sses.slice().sort((a,b) => (b.sse_killed_total??0)-(a.sse_killed_total??0));
            let rank=1;
            let prevTotal: number|null=null;
            sse2s.forEach((item: SekaiStageEnemyDataRankExt, idx) => {
                if(item.sse_killed_total!==prevTotal) {
                    rank = idx + 1;
                }
                item.dummy_rank=rank;
                prevTotal=item.sse_killed_total??0;
            });
            return sse2s;
        }
        return sses;
    }

    @computed
    get SSEnemyKilleds() {
        return this.settings.ssinit.ssekilleds;
    }

    @computed
    get CurrSSEenemyKilleds() {
        return this.CheckSSWaveKilled(this.CurrWaveData.sswid);
    }

    @computed
    get IsDoingApi() {
        return this.xhr!=null;
    }

    @computed
    get IsKilledMax() {
        return this.CurrSSEenemyKilleds.length==this.CurrWaveData.max_kills;
    }

    GetSSWaveEnemys(sswid: number) {
        return this.SSWaveDatas.find((ssw) => ssw.sswid==sswid)?.ssenemys??[];
    }

    CheckSSWaveKilled(sswid: number) {
        return (this.GetSSWaveEnemys(sswid).map(sse => sse.sseid)??[]).filter(sseid => this.SSEnemyKilleds.includes(sseid));
    }

    CheckSSWaveKilledMax(sswid: number) {
        return (this.SSWaveDatas.find((ssw) => ssw.sswid==sswid)?.max_kills??0)<=this.CheckSSWaveKilled(sswid).length;
    }

    onSSEnemyEncountered(sseid: number) {
        let url=aroute(this.settings.end_point,"ss.sse_encountered",{
            "sseid": sseid
        });
        let method="PUT";

        if(this.SSEnemyKilleds.includes(sseid)) {
            method="DELETE"
        }
        this.DoApiAsync(url,null,method);
    }

    @action
    StepToWave(seq: number) {
        if(this.SSWaveDatas.length>seq) {
            this.state.wave=seq;
        }
    }

    @action
    private DoApiAsync(url: string,data: any,method: string="POST") {
        if(this.IsDoingApi) return;

        this.xhr=$.ajax(url,{
            data: data,
            method: method,
        });
        this.xhr.done((res) => runInAction(() => {
            if(res.result.ssekilleds!==undefined) {
                this.settings.ssinit.ssekilleds=res.result.ssekilleds;
            }
        })).fail(
            (xhr,status) => {
                onXhrError(xhr,status);
            }
        ).always(action(() => {
            this.xhr=null;
        }));
    }
}