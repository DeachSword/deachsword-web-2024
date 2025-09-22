import { AreasTalkMapData,AreasTalkScenarioData,AreasTalksExtendedJson,RespAreasTalksInitData,RespAreasTalksScenarioInitData } from "interfaces/PJSK/areas-extended-json";
import { action,computed,makeObservable,observable,runInAction } from "mobx";
import { aroute,onXhrError } from "utils/ajax";
import { initConfigurations } from "utils/common";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

export enum InitState {
    None,
    InitData,
    InitDataCompleted,
    InitScenarioData,
    InitScenarioDataCompleted,
    Completed=18
}

interface State {
    init_state?: InitState;
    talk_map_ids?: string[];
    talk_map_datas?: { [key: string]: AreasTalkMapData };
    talk_scenario_ids?: string[];
    talk_scenario_datas?: { [key: string]: AreasTalkScenarioData };
    talk_map_id?: string;
}

export default class Controller {
    @observable state: State;
    @observable settings: AreasTalksExtendedJson;
    @observable private xhrByInit: JQuery.jqXHR<ApiResp<RespAreasTalksInitData>>|null=null;
    @observable private xhrByFetch: JQuery.jqXHR<ApiResp<RespAreasTalksScenarioInitData>>|null=null;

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
        const _settings=parseJson<AreasTalksExtendedJson>('json-areas-talks');

        this.state=state;
        this.settings=_settings
        setI18n(this.settings.i18n)
        initConfigurations(this.settings.config)
        makeObservable(this);

        this.init();

        $(document).on('turbolinks:before-cache',this.saveState);
    }

    private readonly saveState=() => {
        this.container.dataset.state=JSON.stringify(this.state);
    };

    @computed
    get CurrInitState() {
        return this.state.init_state??InitState.None;
    }

    @computed
    get CurrTalkMapId() {
        return this.state.talk_map_id;
    }

    @computed
    get CurrTalkMapData() {
        if(this.CurrTalkMapId===undefined) return undefined;
        return this.TalkMapDatas?.[this.CurrTalkMapId];
    }

    @computed
    get CurrTalkScenarioData() {
        if(this.CurrTalkMapData===undefined) return undefined;
        return Object.values(this.TalkScenarioDatas??{}).find((val) => val.area_map_id===this.CurrTalkMapId);
    }

    @computed
    get TalkMapIds() {
        return this.state.talk_map_ids;
    }

    @computed
    get TalkMapDatas() {
        return this.state.talk_map_datas;
    }

    @computed
    get TalkScenarioIds() {
        return this.state.talk_scenario_ids;
    }

    @computed
    get TalkScenarioDatas() {
        return this.state.talk_scenario_datas;
    }

    @computed
    get TalkComment() {
        return this.CurrTalkScenarioData?.cmt;
    }



    init() {
        const url=aroute(this.settings.end_point,'api.areatalks.init');
        this.xhrByInit=$.ajax(url,{
            method: "GET",
        });
        this.xhrByInit.done((res) => runInAction(async () => {
            this.state.init_state=InitState.InitData;
            if(res.result.init_datas!==undefined&&Object.keys(res.result.init_datas).length>0) {
                Object.entries(res.result.init_datas).forEach(([key,val]: [string,AreasTalkMapData]) => {
                    if(!this.state.talk_map_datas) this.state.talk_map_datas={};
                    this.state.talk_map_datas[key]=val;
                });
            }
            if(res.result.init_ids!==undefined&&res.result.init_ids.length>0) {
                /*const promises=res.result.init_ids.map(id => {
                    if(!this.state.talk_map_ids) this.state.talk_map_ids=[];
                    if(this.TalkMapDatas===undefined||this.TalkMapDatas[id]===undefined) {
                        return this.FetchData(id,'init').then((res) => {
                            if(!this.state.talk_map_datas) this.state.talk_map_datas={};
                            this.state.talk_map_datas[id]=res as AreasTalkMapData;
                        });
                    }
                    this.state.talk_map_ids.push(id);
                });
                Promise.all(promises).then(() => {
                    this.state.init_state=InitState.InitDataCompleted;
                    this.FetchAllTalkData();
                });*/


                if(!this.state.talk_map_ids) this.state.talk_map_ids=[];
                for(const id of res.result.init_ids) {
                    if(this.TalkMapDatas===undefined||this.TalkMapDatas[id]===undefined) {
                        const fetchResult=await this.FetchData(id,'init');
                        if(fetchResult) {
                            if(!this.state.talk_map_datas) this.state.talk_map_datas={};
                            this.state.talk_map_datas[id]=fetchResult as AreasTalkMapData;
                        }
                    }
                    this.state.talk_map_ids.push(id);
                }

                this.state.init_state=InitState.InitDataCompleted;
                this.FetchAllTalkData();
            }
        })).fail(
            (xhr,status) => {
                onXhrError(xhr,status);
            }
        ).always(action(() => {
            this.xhrByInit=null;
        }));
    }

    FetchAllTalkData() {
        const url=aroute(this.settings.end_point,'api.areatalks.fetch_all');
        this.xhrByFetch=$.ajax(url,{
            method: "GET",
        })
        this.xhrByFetch.done((res) => runInAction(async () => {
            this.state.init_state=InitState.InitScenarioData;
            if(res.result.scenario_datas!==undefined&&Object.keys(res.result.scenario_datas).length>0) {
                Object.entries(res.result.scenario_datas).forEach(([key,val]: [string,AreasTalkScenarioData]) => {
                    if(!this.state.talk_scenario_datas) this.state.talk_scenario_datas={};
                    this.state.talk_scenario_datas[key]=val;
                });
            }
            if(res.result.scenario_ids!==undefined&&res.result.scenario_ids.length>0) {
                /*const promises=res.result.scenario_ids.map(id => {
                    if(!this.state.talk_scenario_ids) this.state.talk_scenario_ids=[];
                    if(this.TalkScenarioDatas===undefined||this.TalkScenarioDatas[id]===undefined) {
                        return this.FetchData(id,'scenario').then((res) => {
                            if(!res) return;
                            if(!this.state.talk_scenario_datas) this.state.talk_scenario_datas={};
                            this.state.talk_scenario_datas[id]=res as AreasTalkScenarioData;
                        })
                    }
                    this.state.talk_scenario_ids.push(id);
                });
                Promise.all(promises).then(() => {
                    this.state.init_state=InitState.Completed;
                });*/
                if(!this.state.talk_scenario_ids) this.state.talk_scenario_ids=[];
                for(const id of res.result.scenario_ids) {
                    if(this.TalkScenarioDatas===undefined||this.TalkScenarioDatas[id]===undefined) {
                        const fetchResult=await this.FetchData(id,'scenario');
                        if(fetchResult) {
                            if(!this.state.talk_scenario_datas) this.state.talk_scenario_datas={};
                            this.state.talk_scenario_datas[id]=fetchResult as AreasTalkScenarioData;
                        }
                    }
                    this.state.talk_scenario_ids.push(id);
                }

                this.state.init_state=InitState.Completed;

            }
        })).fail(
            (xhr,status) => {
                onXhrError(xhr,status);
            }
        ).always(action(() => {
            this.xhrByFetch=null;
        }));
    }

    async FetchData(id: string,type: string): Promise<AreasTalkMapData|AreasTalkScenarioData|undefined> {
        const url=aroute(this.settings.end_point,'api.areatalks.get');
        try {
            const res=await $.ajax({
                url,
                method: "GET",
                data: { id,type }
            });
            return res.result;
        } catch(err: any) {
            onXhrError(err,err.status);
            return undefined;
        } finally {
            runInAction(() => {
                this.xhrByFetch=null;
            });
        }
    }

    GetCharacterIcon(character_id: number) {
        const chars=this.CurrTalkScenarioData?.characters;
        if(!Array.isArray(chars)) return undefined;
        return chars.find((val) => val.id===character_id)?.icon;
    }

    @action
    OnTalkMapClick(id: string) {
        this.state.talk_map_id=id;
        gtag('event','pjsk:areatalks',{
            'event_category': 'areatalks',
            'event_label': id,
            'page_location': window.location.href
        });
    }

    @action
    OnTalkMapClose() {
        this.state.talk_map_id=undefined;
    }
}