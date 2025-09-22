
import { LegendComponentOption,TooltipComponentOption } from "echarts/components";
import { EventUnitBorderDetailExtendedJson } from "interfaces/PJSK/event-unit-border-detail-extended-json";
import { action,computed,makeObservable,observable,runInAction } from "mobx";
import DsEncryptionV2 from "models/ds/DsEncryptionV2";
import { BaseMstResp,CharacterRecord,CheckMstVersionResp,EventRankingTopBirthdayCountRecord,EventRankingTopRangeSummaryRecord,EventRankingTopSummaryRecord,EventRecord,GetCharacterMstListResp,GetEventMstListResp,GetEventRankingSummaryMstListResp,GetTodayBriocheForKagamine11MstListResp,GetWorldBloomRankingSummaryMstListResp,KagamineDummyFateProfile,KagamineFateDoors,WorldBloomSummaryDetailRecord,WorldBloomTopSummaryRecord } from "pjsk/api/msts";
import { aroute,onXhrError } from "utils/ajax";
import { initConfigurations } from "utils/common";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import { TStruck,unpackStruckData } from "utils/struck_unpack";

export enum ViewSettingKey {
    TOPS="tops",
    TOP_RANK_RANGES="top_rank_ranges",
    TOP_BIRTHDAYS="top_birthdays",
}
export enum ViewSettingVal {
    NOTSET,
    LIMITED,
    NOT_LIMITED,
    ALL=99
}

interface State {
    r_events?: EventRecord[];
    r_tops?: EventRankingTopSummaryRecord[];
    r_top_rngs?: EventRankingTopRangeSummaryRecord[];
    r_top_birthdays?: EventRankingTopBirthdayCountRecord[];
    r_world_bloom_tops?: WorldBloomTopSummaryRecord[];
    r_world_bloom_summarys?: WorldBloomSummaryDetailRecord[];
    r_characters?: CharacterRecord[];
    r_kagamine_profiles?: KagamineDummyFateProfile[];
    r_kagamine_events?: EventRecord[];
    r_kagamine_tops_birthday?: EventRankingTopBirthdayCountRecord[];
    s_msts?: string[];
    s_view_settings?: { [key: string]: ViewSettingVal }
}

export default class Controller {
    @observable state: State;
    @observable settings: EventUnitBorderDetailExtendedJson;
    @observable private DsEncV2: DsEncryptionV2;
    @observable private fetchMstListXhr: JQuery.jqXHR<Blob>|null=null;

    constructor(private container: HTMLElement,newBody: HTMLElement) {
        let state: State|null=null;
        try {
            state=JSON.parse(this.container.dataset.state??'null') as (State|null);
        } catch {
            // Do nothing if failed parsing.
        }

        if(state==null) {
            state={
                s_msts: []
            };
        }
        const _settings=parseJson<EventUnitBorderDetailExtendedJson>('json-event-unit-border-detail');

        this.state=state;
        this.settings=_settings
        setI18n(this.settings.i18n)
        initConfigurations(this.settings.config)
        this.DsEncV2=new DsEncryptionV2(() => {
            this.ReqFetchMstTable("verison");
        });
        makeObservable(this);

        $(document).on('turbolinks:before-cache',this.saveState);
    }

    private readonly saveState=() => {
        this.container.dataset.state=JSON.stringify(this.state);
    };

    async ReqFetchMstTable(table_key: string,url?: string,ext_headers: JQuery.PlainObject={}) {
        let callback: any=(resolve: any) => setTimeout(() => { if(this.fetchMstListXhr!==null) { return callback(resolve) } return resolve(true) },200)
        await new Promise(resolve => setTimeout(() => callback(resolve),200));
        if(url===undefined) {
            url=aroute(this.settings.end_point,`api.mst.${table_key}`);
        }
        this.GetMstAsync(table_key,url,ext_headers);
    }

    async CheckMstTable4Chart(table_keys: string[],echarts: any) {
        let callback: any=(resolve: any) => setTimeout(() => {
            if(this.MstStates.filter((t) => table_keys.includes(t)).length!=table_keys.length) {
                return callback(resolve)
            }
            return resolve(true)
        },200)
        await new Promise(resolve => setTimeout(() => callback(resolve),200));
        echarts.hideLoading();
    }

    IsMstLoaded(table_keys: string[]) {
        return this.MstStates.filter((t) => table_keys.includes(t)).length==table_keys.length;
    }

    @computed
    get MstStates() {
        return this.state.s_msts??[];
    }

    @computed
    get Events() {
        return this.state.r_events?.filter((e) => !e.is_world_bloom)
    }

    @computed
    get KagamineEvents() {
        return this.state.r_kagamine_events?.filter((e) => !e.is_world_bloom)
    }

    @computed
    get AllEvents() {
        return [...this.KagamineEvents??[],...this.Events??[]].sort((a,b) => a.id-b.id);
    }

    @computed
    get WorldBlooms() {
        return this.state.r_events?.filter((e) => e.is_world_bloom)??[]
    }

    @computed
    get EventNames() {
        return this.Events?.map((e) => e.name);
    }

    @computed
    get KagamineEventNames() {
        return this.KagamineEvents?.map((e) => e.name);
    }

    @computed
    get AllEventNames() {
        return this.AllEvents?.map((e) => e.name);
    }

    @computed
    get WorldBloomNames() {
        return this.WorldBlooms?.map((e) => e.name);
    }
    @computed
    get KagamineProfiles() {
        return this.state.r_kagamine_profiles??[]
    }
    @computed
    get Chartacters() {
        return this.state.r_characters??[];
    }

    @computed
    get AllChartacters() {
        const kps: CharacterRecord[]=this.KagamineProfiles.map((v) => {
            return {
                id: v.id,
                name: v.display_name,
                birthday: v.birthday,
                image: v["要ii要ii志峰我要你der愛"]
            }
        }).filter(v => !this.ChartacterNames.includes(v.name))
        return [...this.Chartacters??[],...kps];
    }

    @computed
    get ChartacterNames() {
        return this.Chartacters.map((e) => e.name);
    }

    @computed
    get KagamineProfileNames() {
        return this.KagamineProfiles?.map((e) => e.display_name);
    }

    @computed
    get AllChartacterNames() {
        return this.AllChartacters.map(v => v.name);
    }

    @computed
    get ChartacterNameAndImages() {
        return Object.fromEntries(
            this.AllChartacterNames?.map(
                item => [item,{
                    id: this.AllChartacters?.find(item2 => item2.name==item)?.id,
                    img: this.AllChartacters?.find(item2 => item2.name==item)?.image
                }]
            )??[]
        );
    }

    @computed
    get ChartacterNameAndImageLabels() {
        const base={
            value: {
                lineHeight: 30,
                align: 'center'
            }
        }
        return {
            ...base,
            ...Object.fromEntries(
                Object.entries(this.ChartacterNameAndImages).map(([key,value]) => [`chr_${value.id}`,{
                    height: 24,
                    align: 'center',
                    backgroundColor: {
                        image: value.img
                    }
                }])
            )
        };
    }

    @computed
    get ChartacterBirthdays() {
        return this.state.r_characters?.map((e) => {
            return {
                "4c": e.id,
                birthday: e.birthday
            };
        }
        );
    }

    @computed
    get EventTopRecords() {
        return this.state.r_tops??[];
    }

    @computed
    get EventTopRangeRecords() {
        return this.state.r_top_rngs??[];
    }

    @computed
    get WorldBloomTopRecords() {
        return this.state.r_world_bloom_tops??[];
    }

    @computed
    get WorldBloomSummaryRecords() {
        return this.state.r_world_bloom_summarys??[];
    }

    @computed
    get EventTopBirthdayRecords() {
        return this.state.r_top_birthdays??[];
    }

    @computed
    get KagamineEventTopBirthdayRecords() {
        return this.state.r_kagamine_tops_birthday??[];
    }

    @computed
    get AllEventTopBirthdayRecords() {
        let d2=this.KagamineEventTopBirthdayRecords;
        //let r: EventRankingTopBirthdayCountRecord[]=[...this.EventTopBirthdayRecords];
        const r = new Map();
        this.EventTopBirthdayRecords.forEach(record => {
            r.set(record["4c"], {
                ...record
            });
        });
        d2.forEach(e => {
            if (r.has(e["4c"])) {
                const existingRecord = r.get(e["4c"]);
                existingRecord.num += e.num;
                existingRecord.total += e.total;
            } else {
                r.set(e["4c"], { ...e }); // 新增一個對象避免對原始對象的引用
            }
        });
        return Array.from(r.values());;
    }

    @computed
    get EventRankingRecordTopConfig() {
        return (this.settings.config?.event_ranking_record_tops??{
            1: "T1",
            2: "T2",
            3: "T3",
            10: "T10",
            100: "T100",
        }) as { [key: number]: string };
    }

    @computed
    get EventRankingRecordTopKeys() {
        return Object.keys(this.EventRankingRecordTopConfig);
    }

    @computed
    get EventRankingRecordTopVal() {
        return this.EventRankingRecordTopKeys.map((num: any) => this.EventRankingRecordTopConfig[num]);
    }

    @computed
    get EventRankingRangeRecordRangeKeys() {
        return [...new Set((this.EventTopRangeRecords??[]).map((record) => record.rng))];
    }

    @computed
    get EventRankingRangeRecordRangeVals() {
        return this.EventRankingRangeRecordRangeKeys.map((rng) => this.EventTopRangeRecords.filter((record) => record.rng==rng));
    }

    @computed
    get EventTopRecordSeries() {
        let _EventTopRecordIds: number[]=[];
        switch(this.getViewSetting(ViewSettingKey.TOPS)) {
            case ViewSettingVal.NOTSET:
            case ViewSettingVal.LIMITED:
                if(this.Events) {
                    _EventTopRecordIds=this.Events.map((v) => v.id);
                }
                break;
            case ViewSettingVal.NOT_LIMITED:
                if(this.KagamineEvents) {
                    _EventTopRecordIds=this.KagamineEvents.map((v) => v.id);
                }
                break;
            case ViewSettingVal.ALL:
                _EventTopRecordIds=[...this.Events?.map((v) => v.id)??[],...this.KagamineEvents?.map((v) => v.id)??[]];
                break;

            default:
                break;
        }
        const _EventTopRecords=this.EventTopRecords.filter((record) => _EventTopRecordIds.includes(record.event_record_id)).sort((a,b) => a.event_record_id-b.event_record_id);

        return (this.EventRankingRecordTopKeys.map((num: any) => {
            const n=this.EventRankingRecordTopConfig[num];
            return {
                name: n,
                type: 'line',
                data: _EventTopRecords.filter((record) => record.rk==num).sort((a,b) => a.event_record_id-b.event_record_id).map((record) => record.pt)
            }
        })??[]).filter((record) => record.data.length>0);
    }

    @computed
    get EventTopRangeByRankingRecordSeries() {
        let _EventTopRecordIds: number[]=[];
        switch(this.getViewSetting(ViewSettingKey.TOP_RANK_RANGES)) {
            case ViewSettingVal.NOTSET:
            case ViewSettingVal.LIMITED:
                if(this.Events) {
                    _EventTopRecordIds=this.Events.map((v) => v.id);
                }
                break;
            case ViewSettingVal.NOT_LIMITED:
                if(this.KagamineEvents) {
                    _EventTopRecordIds=this.KagamineEvents.map((v) => v.id);
                }
                break;
            case ViewSettingVal.ALL:
                _EventTopRecordIds=this.AllEvents.map(v => v.id);
                break;

            default:
                break;
        }
        return this.EventRankingRangeRecordRangeKeys.slice().sort((a,b) => Number(b.split("-")[0])-Number(a.split("-")[0])).map((num) => {
            return {
                name: num,
                type: 'line',
                smooth: true,
                stack: 'Total',
                lineStyle: {
                    width: 0
                },
                areaStyle: {},
                emphasis: {
                    focus: 'series'
                },
                data: this.EventTopRangeRecords.filter((record) => record.rng==num&&_EventTopRecordIds.includes(record.event_record_id)).sort((a,b) => a.event_record_id-b.event_record_id).map((record) => record.pt)
            }
        })??[];
    }

    @computed
    get EventTopBirthdayByRankingRecordSeries() {
        let cns=this.ChartacterNames;
        let tops=this.EventTopBirthdayRecords;
        switch(this.getViewSetting(ViewSettingKey.TOP_BIRTHDAYS)) {
            case ViewSettingVal.NOTSET:
            case ViewSettingVal.LIMITED:
                cns=this.ChartacterNames;
                tops=this.EventTopBirthdayRecords;
                break;
            case ViewSettingVal.NOT_LIMITED:
                cns=this.KagamineProfileNames;
                tops=this.KagamineEventTopBirthdayRecords;
                break;
            case ViewSettingVal.ALL:
                cns=this.AllChartacterNames;
                tops=this.AllEventTopBirthdayRecords;
                break;

            default:
                break;
        }
        return [{
            name: "TOP100分數尾數為生日",
            type: 'bar',
            label: {
                show: true,
                position: 'inside',
                formatter: (params: any) => {
                    const value=params.data;
                    const total=tops.reduce((sum,item) => {
                        return sum+item.num;
                    },0);
                    return ''+value+'次\n'+(value/total*100).toFixed(2)+'%';
                },
            },
            data: cns.map(cn => {
                let c=this.AllChartacters.find(v => v.name==cn);
                if(c!==undefined) {
                    return tops.filter((record2) => record2["4c"]==c.id).reduce((sum,item) => {
                        return sum+item.num;
                    },0);
                }
                return 0;
                //return this.AllChartacters?.map((record) => (this.EventTopBirthdayRecords.filter((record2) => record2["4c"]==record.id)[0]?.num)??0)
            })
        },{
            name: "總分",
            type: 'line',
            yAxisIndex: 1,
            data: cns.map(cn => {
                let c=this.AllChartacters.find(v => v.name==cn);
                if(c!==undefined) {
                    return tops.filter((record2) => record2["4c"]==c.id).reduce((sum,item) => {
                        return sum+item.total;
                    },0);
                }
                return 0;
                //return this.AllChartacters?.map((record) => (this.EventTopBirthdayRecords.filter((record2) => record2["4c"]==record.id)[0]?.total)??0)
            })
        }];
    }

    @computed
    get EventTopWorldBloomByRankingRecordSeries() {
        return [
            ...(this.WorldBloomNames?.map((name) => {
                return {
                    name: `${name}[Top總分]`,
                    type: 'line',
                    data: this.state.r_characters?.map((char) => {
                        return this.WorldBloomSummaryRecords.find((record) => record.character_id==char.id)?.pt_max??0
                    })
                }
            })??[]),
            ...((this.EventRankingRecordTopKeys.map((rank: any) => {
                const name=this.EventRankingRecordTopConfig[rank];
                return {
                    name: name,
                    type: 'bar',
                    stack: "Total Pt.",
                    yAxisIndex: 1,
                    data: this.state.r_characters?.map((char) => {
                        return this.WorldBloomTopRecords.filter((record) => record.character_id==char.id&&record.rk==rank).reduce((acc,curr) => acc+curr.pt,0);
                    }),
                    emphasis: {
                        focus: 'series'
                    },
                    markLine: {
                        data: [1,2,3,10,100].includes(rank)? [{ type: 'average',name: 'Avg' }]:[]
                    }
                }
            })??[]).filter((record) => record.data&&record.data.reduce((acc,curr) => acc+curr,0)>0)),
        ];
    }

    @computed
    get ViewSettings() {
        return this.state.s_view_settings??{};
    }

    @action
    unpackStruckData=(table_key: string,data: BaseMstResp,_from: string) => {
        let d: TStruck<any>;
        if(data.sk!==undefined&&data.sv!==undefined) {
            switch(table_key) {
                case "verison":
                    d=(data as TStruck<CheckMstVersionResp>);
                    const mvs=unpackStruckData(d) as CheckMstVersionResp;
                    mvs.mstVersionSummaryList.forEach(mst => {
                        this.ReqFetchMstTable(mst.mstTableKey,mst.gw_door);
                    });
                    break;
                case "event":
                    d=(data as TStruck<GetEventMstListResp>);
                    const r_eml=unpackStruckData(d) as GetEventMstListResp;
                    this.state.r_events=r_eml.events;
                    break;
                case "event_ranking_summary":
                    d=(data as TStruck<GetEventRankingSummaryMstListResp>);
                    const r_ersml=unpackStruckData(d) as GetEventRankingSummaryMstListResp;
                    this.state.r_tops=r_ersml.tops;
                    this.state.r_top_rngs=r_ersml.top_range_4_rks;
                    this.state.r_top_birthdays=r_ersml.top_birthdays;
                    break;
                case "world_bloom_ranking_summary":
                    d=(data as TStruck<GetWorldBloomRankingSummaryMstListResp>);
                    const r_wbrsml=unpackStruckData(d) as GetWorldBloomRankingSummaryMstListResp;
                    this.state.r_world_bloom_tops=r_wbrsml.tops;
                    this.state.r_world_bloom_summarys=r_wbrsml.summarys;
                    break;
                case "character":
                    d=(data as TStruck<GetCharacterMstListResp[]>);
                    const r_cml=unpackStruckData(d) as GetCharacterMstListResp[];
                    this.state.r_characters=r_cml;
                    break;
                case "today_brioche_for_kagamine_11":
                    d=(data as TStruck<GetTodayBriocheForKagamine11MstListResp>);
                    const my_kagamine_info=unpackStruckData(d) as GetTodayBriocheForKagamine11MstListResp;

                    switch(my_kagamine_info.fate.door) {
                        case KagamineFateDoors.RINGOKU:
                            const ringoku=my_kagamine_info.fate.key;
                            this.state.r_kagamine_profiles=[];
                            Object.entries(ringoku).forEach(([key,value]) => {
                                const dummy_profile=value as KagamineDummyFateProfile;
                                const _profile={
                                    id: Number(key),
                                    name: dummy_profile.display_name,
                                    image: dummy_profile["要ii要ii志峰我要你der愛"],
                                    birthday: dummy_profile.birthday
                                }
                                if(this.state.r_characters?.find((v) => v.id==_profile.id)==undefined) {
                                    // this.state.r_characters?.push(_profile);
                                }
                                this.state.r_kagamine_profiles?.push(dummy_profile);
                            });
                            break;
                        case KagamineFateDoors.OYATSU_JI:
                            const oyatsuji=my_kagamine_info.fate.key;
                            this.state.r_kagamine_events=[];
                            Object.entries(oyatsuji['events']).forEach(([key,value]) => {
                                this.state.r_kagamine_events?.push(value as EventRecord);
                            });
                            break;
                        case KagamineFateDoors.SHOKEI:
                            const shokei=my_kagamine_info.fate.key as GetEventRankingSummaryMstListResp;

                            this.state.r_tops=[...this.state.r_tops??[],...shokei.tops];
                            this.state.r_top_rngs=[...this.state.r_top_rngs??[],...shokei.top_range_4_rks];
                            this.state.r_kagamine_tops_birthday=shokei.top_birthdays;
                            break;

                        default:
                            break;
                    }
                    if(my_kagamine_info["next-fate"].length>0) {
                        let ext_headers={
                            "next-fate": my_kagamine_info["next-fate"],
                            "is_oyatsu_ji": my_kagamine_info.is_oyatsu_ji,
                        };
                        this.ReqFetchMstTable(table_key,_from,ext_headers);
                    }
                    break;
                default:
                    $.notify({
                        message: `未知的table: ${table_key}, 請聯絡管理員!`
                    },{
                        type: 'danger',
                        placement: {
                            from: "top",
                            align: "right"
                        },
                        delay: 15000
                    })
                    break;
            }
            this.state.s_msts=this.MstStates;
            this.state.s_msts.push(table_key);
        } else {
            $.notify({
                message: `未知的table資料: ${table_key}, 請聯絡管理員!`
            },{
                type: 'danger',
                placement: {
                    from: "top",
                    align: "right"
                },
                delay: 15000
            })
        }
    }

    @action
    ChangeViewSetting(view_key: ViewSettingKey,new_set: ViewSettingVal) {
        this.state.s_view_settings=this.ViewSettings;
        this.state.s_view_settings[view_key]=new_set;
    }

    @action
    private GetMstAsync(table_key: string,url: string,ext_headers: JQuery.PlainObject={}) {
        if(this.fetchMstListXhr!=null) return;

        this.fetchMstListXhr=$.ajax(url,{
            data: this.DsEncV2.Encode({
                "X-DSMPQS": window.location.pathname,
                ...ext_headers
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
        this.fetchMstListXhr.done((res) => runInAction(() => {
            res.arrayBuffer().then((buf) => {
                let resp=this.DsEncV2.Decode<BaseMstResp>(buf);
                if(resp.errors===undefined) {
                    this.unpackStruckData(table_key,resp.result,url);
                } else {
                    let em=`Server Error! Status: ${resp.code}\nCode :${resp.errors[0].code}, Reason: ${resp.errors[0].reason}`
                    $.notify({
                        message: em
                    },{
                        type: 'danger',
                        placement: {
                            from: "top",
                            align: "right"
                        },
                        delay: 15000
                    })
                }
            })

        })).fail(
            (xhr,status) => {
                onXhrError(xhr,status);
            }
        ).always(action(() => {
            this.fetchMstListXhr=null;
        }));
    }

    getViewSetting(view_key: ViewSettingKey) {
        return this.ViewSettings[view_key]??ViewSettingVal.NOTSET;
    }

    formatNumber(num: number): string {
        if(num>=100_000_000) {
            return (num/100_000_000).toFixed(1)+'E';
        } else if(num>=10_000) {
            return (num/10_000).toFixed(1)+'W';
        } else {
            return num.toLocaleString();
        }
    }

    get EChartOptionBase(): any {
        let tooltip: TooltipComponentOption={
            trigger: 'axis',
            type: 'scroll',
            axisPointer: {
                type: "shadow"
            }
        };
        let legend: LegendComponentOption={
            textStyle: {
                color: "hsla(var(--ds-colour-b1)) !important;"
            },
            inactiveColor: "hsla(var(--ds-colour-b1), 0.6) !important;"
        }
        let xAxis={
            type: 'category',
            axisLabel: {
                rotate: 60,
                width: 90,
                overflow: "truncate"
            }
        }
        return {
            tooltip,
            legend,
            grid: {
                left: '0%',
                right: '0%',
                bottom: '0%',
                containLabel: true
            },
            xAxis,
            yAxis: {
                type: 'value',
                axisLabel: {
                    formatter: (v: any) => this.formatNumber(v)
                }
            },
        };
    }

    EChartOptionByTops() {
        let opt=this.EChartOptionBase;
        opt.xAxis.boundaryGap=false;
        (opt.legend as any).data=this.EventRankingRecordTopVal;
        (opt.xAxis as any).data=this.EventNames;
        (opt.series as any)=this.EventTopRecordSeries;
        switch(this.getViewSetting(ViewSettingKey.TOPS)) {
            case ViewSettingVal.NOTSET:
            case ViewSettingVal.LIMITED:
                (opt.xAxis as any).data=this.EventNames;
                break;
            case ViewSettingVal.NOT_LIMITED:
                (opt.xAxis as any).data=this.KagamineEventNames;
                break;
            case ViewSettingVal.ALL:
                (opt.xAxis as any).data=this.AllEventNames;
                break;

            default:
                break;
        }
        return opt;
    }

    EChartOptionByTopRankRanges() {
        let opt=this.EChartOptionBase;
        opt.tooltip.axisPointer.type="cross"
        opt.legend.data=this.EventRankingRangeRecordRangeKeys;
        opt.xAxis.data=this.EventNames;
        opt.xAxis.boundaryGap=false;
        opt.series=this.EventTopRangeByRankingRecordSeries;

        switch(this.getViewSetting(ViewSettingKey.TOP_RANK_RANGES)) {
            case ViewSettingVal.NOTSET:
            case ViewSettingVal.LIMITED:
                opt.xAxis.data=this.EventNames;
                break;
            case ViewSettingVal.NOT_LIMITED:
                opt.xAxis.data=this.KagamineEventNames;
                break;
            case ViewSettingVal.ALL:
                opt.xAxis.data=this.AllEventNames;
                break;

            default:
                break;
        }
        return opt;
    }

    EChartOptionByTopBirthdays() {
        let opt=this.EChartOptionBase;
        opt.tooltip.axisPointer.type="shadow"
        opt.xAxis.data=this.ChartacterNames;

        switch(this.getViewSetting(ViewSettingKey.TOP_BIRTHDAYS)) {
            case ViewSettingVal.NOTSET:
            case ViewSettingVal.LIMITED:
                opt.xAxis.data=this.ChartacterNames;
                break;
            case ViewSettingVal.NOT_LIMITED:
                (opt.xAxis as any).data=this.KagamineProfileNames;
                break;
            case ViewSettingVal.ALL:
                (opt.xAxis as any).data=this.AllChartacterNames;
                break;

            default:
                break;
        }

        opt.xAxis['axisLabel']={
            formatter: (value: any) => {
                const chr_id=this.AllChartacters?.find(item2 => item2.name==value)?.id;
                return '{chr_'+chr_id+'|}\n{value|'+value+'}';
            },
            margin: 5,
            rich: this.ChartacterNameAndImageLabels,
            interval: 0
        }
        opt.yAxis=[
            {
                type: 'value',
                name: 'Total Count',
                position: 'right',
                alignTicks: true,
                axisLine: {
                    show: true,
                },
                axisLabel: {
                    formatter: (v: any) => this.formatNumber(v)
                }
            },
            {
                type: 'value',
                name: 'Total Pt.',
                position: 'left',
                alignTicks: true,
                axisLine: {
                    show: true,
                },
                axisLabel: {
                    formatter: (v: any) => this.formatNumber(v)
                }
            },
        ];
        opt.series=this.EventTopBirthdayByRankingRecordSeries;
        return opt;
    }

    EChartOptionByTopWorldBlooms() {
        let opt=this.EChartOptionBase;
        opt.tooltip.axisPointer.type="cross"
        opt.xAxis.data=this.ChartacterNames;
        opt.xAxis['axisLabel']={
            formatter: (value: any) => {
                const chr_id=this.state.r_characters?.find(item2 => item2.name==value)?.id;
                return '{chr_'+chr_id+'|}\n{value|'+value+'}';
            },
            margin: 5,
            rich: this.ChartacterNameAndImageLabels,
            interval: 0
        }
        opt.yAxis=[
            {
                type: 'value',
                name: 'Top Pt.',
                position: 'left',
                alignTicks: true,
                axisLine: {
                    show: true,
                },
                axisLabel: {
                    formatter: (v: any) => this.formatNumber(v)
                }
            },
            {
                type: 'value',
                name: 'Total Pt.',
                position: 'right',
                alignTicks: true,
                axisLine: {
                    show: true,
                },
                axisLabel: {
                    formatter: (v: any) => this.formatNumber(v)
                }
            },
        ];
        opt.series=this.EventTopWorldBloomByRankingRecordSeries;
        return opt;
    }
}