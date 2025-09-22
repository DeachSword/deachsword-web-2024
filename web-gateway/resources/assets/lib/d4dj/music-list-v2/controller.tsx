
import { ChartData,ChartDifficultyNameData,ChartNoteCountData,ClearCountData,DisplayFieldData,MusicData,MusicListV2ExtendedJson } from "interfaces/d4dj/music-list-v2-extended-json";
import { action,computed,makeObservable,observable,runInAction } from "mobx";
import { aroute,onXhrError } from "utils/ajax";
import { setD4Region } from "utils/d4dj";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import { unpackStruckData } from "utils/struck_unpack";


interface State {
    musics?: MusicData[];
    clear_counts?: ClearCountData[];
    charts?: ChartData[];
    display_fields?: DisplayFieldData[];
    chart_note_counts?: ChartNoteCountData[];
    chart_difficulty_names?: ChartDifficultyNameData[];

    filter_settings: {
        diff_range?: number[];
        diff_types?: number[];
        music_title?: string;
        music_lyrist?: string;
        music_composer?: string;
        music_arranger?: string;
    },

    order_by?: string|null;
    order?: string;
}

export default class Controller {
    @observable state: State;
    @observable settings: MusicListV2ExtendedJson;
    cache_music_charts: { [key: number]: ChartData[] }={}
    cache_chart_note_counts: { [key: number]: ChartNoteCountData }={}
    @observable private xhr: JQuery.jqXHR<ApiResp<MusicListV2ExtendedJson['data']>>|null=null;

    constructor(private container: HTMLElement,private newBody: HTMLElement) {
        let state: State|null=null;
        try {
            state=JSON.parse(this.container.dataset.state??'null') as (State|null);
        } catch {
            // Do nothing if failed parsing.
        }

        if(state==null) {
            state={
                filter_settings: {}
            };
        }
        const _settings=parseJson<MusicListV2ExtendedJson>('json-music-list-v2');

        this.state=state;
        this.settings=_settings
        this.unpackData()

        setD4Region(this.settings.common.region)
        setI18n(this.settings.i18n)
        makeObservable(this);

        $(document).on('turbolinks:before-cache',this.saveState);

        this.fetchMusicApCount();
    }

    destroy() {
        this.saveState();
        $(document).off('turbolinks:before-cache',this.saveState);
    }

    @computed
    get OrderBy() {
        return this.state.order_by??null
    }

    @computed
    get Order() {
        return this.state.order=="desc"? "desc":"asc"
    }

    @computed
    get ClearCounts() {
        return this.state.clear_counts??[]
    }

    @computed
    get ClearCountByEz() {
        return this.ClearCounts.filter(v => v.diff_type===1)
    }

    @computed
    get ClearCountByNm() {
        return this.ClearCounts.filter(v => v.diff_type===2)
    }

    @computed
    get ClearCountByHr() {
        return this.ClearCounts.filter(v => v.diff_type===3)
    }

    @computed
    get ClearCountByEx() {
        return this.ClearCounts.filter(v => v.diff_type===4)
    }

    @computed
    get Musics() {
        return this.state.musics??[]
    }

    @computed
    get NewMusics(): MusicData[] {
        return this.Musics.reduce((acc: MusicData[],curr) => {
            if(acc.length===0||curr.start_time>acc[0].start_time) {
                acc=[curr];
            } else if(curr.start_time===acc[0].start_time) {
                acc.push(curr);
            }
            return acc;
        },[])
    }

    @computed
    get FiltedMusics() {
        const filted_charts=this.FiltedCharts;
        const filted_chart_id=filted_charts.map(v => v.id)
        const filted_mid=filted_charts.map(v => v.mid)
        const show_overtime=this.DisplayOtherFields.find(v => v.name=="show_overtime");
        const now=Date.now()/1000;
        const order_by=this.OrderBy;
        const order=this.Order;
        return this.Musics.filter(v => {
            return filted_mid.includes(v.id)
        }).filter(v => {
            const is_overtime=v.end_time<now;
            return show_overtime!==undefined? (show_overtime.is_def? true:!is_overtime):!is_overtime;
        }).filter(v => {
            const title_filter=this.MusicTitleFilter;
            const lyrist_filter=this.MusicLyristFilter;
            const composer_filter=this.MusicComposerFilter;
            const arranger_filter=this.MusicArrangerFilter;
            const show_hiddem_filter=this.ShowHiddenFilter;
            return (title_filter!=null? v.name.toLowerCase().includes(title_filter.toLowerCase()):true)&&(lyrist_filter!=null? v.lyrist.toLowerCase().includes(lyrist_filter.toLowerCase()):true)&&(composer_filter!=null? v.composer.toLowerCase().includes(composer_filter.toLowerCase()):true)&&(arranger_filter!=null? v.arranger.toLowerCase().includes(arranger_filter.toLowerCase()):true)&&(show_hiddem_filter? true:(v.is_hidden? false:true));
        }).sort((a,b) => {
            let d=0;
            switch(order_by) {
                case null:
                    d=a.id-b.id;
                    break;
                case "bpm":
                    d=a.bpm-b.bpm;
                    break;
                case "category":
                    d=a.category-b.category;
                    break;
                case "diffs":
                    const a_diffs=this.GetMusicCharts(a.id).filter(v => filted_chart_id.includes(v.id)).filter(item => /^[0-9]+(\.[0-9]+)?$/.test(item.level)).map(v => parseFloat(v.level)).filter(lv => lv<100);
                    const b_diffs=this.GetMusicCharts(b.id).filter(v => filted_chart_id.includes(v.id)).filter(item => /^[0-9]+(\.[0-9]+)?$/.test(item.level)).map(v => parseFloat(v.level)).filter(lv => lv<100);
                    if(a_diffs.length>0&&b_diffs.length>0) {
                        if(order==="asc") {
                            const a_minlv=Math.min(...a_diffs);
                            const b_minlv=Math.min(...b_diffs);
                            d=a_minlv-b_minlv;
                        } else {
                            const a_maxlv=Math.max(...a_diffs);
                            const b_maxlv=Math.max(...b_diffs);
                            d=a_maxlv-b_maxlv;
                        }
                    } else {
                        d=(a_diffs.length>0? 1:0)-(b_diffs.length>0? 1:0);
                    }
                    break;
                case "note_count":
                    const a_note_counts=this.GetMusicCharts(a.id).filter(v => filted_chart_id.includes(v.id)).map(v => this.GetChartNoteCounts(v.id)?.count??0);
                    const b_note_counts=this.GetMusicCharts(b.id).filter(v => filted_chart_id.includes(v.id)).map(v => this.GetChartNoteCounts(v.id)?.count??0);
                    if(a_note_counts.length>0&&b_note_counts.length>0) {
                        if(order==="asc") {
                            const a_minlv=Math.min(...a_note_counts);
                            const b_minlv=Math.min(...b_note_counts);
                            d=a_minlv-b_minlv;
                        } else {
                            const a_maxlv=Math.max(...a_note_counts);
                            const b_maxlv=Math.max(...b_note_counts);
                            d=a_maxlv-b_maxlv;
                        }
                    } else {
                        d=(a_note_counts.length>0? 1:0)-(b_note_counts.length>0? 1:0);
                    }
                    break;
                default:
                    break;
            }
            return order==="asc"? d:-d;
        })
    }

    @computed
    get FiltedCharts() {
        const [min_diff,max_diff]=this.DiffRangeFilter;
        return this.Charts.filter(v => {
            var chart_lv_filter=this.DiffRangeFilter==this.MusicDiffRanges
            var chart_diff_filter=this.DiffTypeFilter.length==0||this.DiffTypeFilter.includes(v.difficulty)
            if(!chart_lv_filter) {
                const match=/^[0-9]+(\.[0-9]+)?$/.test(v.level)
                if(match) {
                    const lv=parseFloat(v.level)
                    chart_lv_filter=lv>=min_diff&&lv<=max_diff
                } else {
                    chart_lv_filter=true;
                }
            }
            return chart_lv_filter&&chart_diff_filter;
        })
    }

    @computed
    get DisplayFields() {
        return this.state.display_fields??[]
    }

    @computed
    get DisplayTableFields() {
        return this.DisplayFields.filter(v => v.group==0)
    }

    @computed
    get DisplayOtherFields() {
        return this.DisplayFields.filter(v => v.group==1)
    }

    @computed
    get Charts() {
        return this.state.charts??[]
    }

    @computed
    get ChartNoteCounts() {
        return this.state.chart_note_counts??[]
    }

    @computed
    get ChartDifficultyNames() {
        return this.state.chart_difficulty_names??[]
    }

    @computed
    get FilterSettings() {
        return this.state.filter_settings
    }

    @computed
    get MusicDiffRanges() {
        const nlvs=this.Charts.filter(item => /^[0-9]+(\.[0-9]+)?$/.test(item.level)).map(item => parseFloat(item.level)).filter(lv => lv<100);
        const maxlv=Math.max(...nlvs);
        const minlv=Math.min(...nlvs);
        return [minlv,maxlv]
    }

    @computed
    get DiffRangeFilter() {
        return this.FilterSettings?.diff_range??this.MusicDiffRanges
    }

    @computed
    get DiffTypeFilter() {
        return this.FilterSettings?.diff_types??[]
    }

    @computed
    get MusicTitleFilter() {
        return this.FilterSettings?.music_title??null
    }

    @computed
    get MusicLyristFilter() {
        return this.FilterSettings?.music_lyrist??null
    }

    @computed
    get MusicComposerFilter() {
        return this.FilterSettings?.music_composer??null
    }

    @computed
    get MusicArrangerFilter() {
        return this.FilterSettings?.music_arranger??null
    }

    @computed
    get ShowHiddenFilter() {
        return this.DisplayOtherFields.find(v => v.name==="show_hidden")?.is_def??false;
    }

    GetMusicById(music_id: number) {
        return this.Musics.find(v => v.id==music_id);
    }

    GetMusicCoverUrl(music_id: number) {
        return aroute(this.settings.end_point,'music_cover',{
            music_id: music_id
        })
    }

    GetMusicArt(music: MusicData) {
        let art='';
        return (music.lyrist!='-'? art=music.lyrist:art=music.arranger)&&(music.arranger!='-'&&art!=music.arranger)? art+=` + ${music.arranger}`:art
    }

    GetMusicArts(music: MusicData) {
        let arts: string[]=[music.lyrist];
        if(!arts.includes(music.composer)) {
            arts.push(music.composer)
        }
        if(!arts.includes(music.arranger)) {
            arts.push(music.arranger)
        }
        return arts;
    }

    GetMusicCharts(music_id: number) {
        if(music_id in this.cache_music_charts) {
            return this.cache_music_charts[music_id];
        }
        const r=this.Charts.filter(v => v.mid===music_id);
        if(r.length>0) {
            this.cache_music_charts[music_id]=r;
        }
        return r
    }

    GetChartDiffName(difficulty: number) {
        const d=this.ChartDifficultyNames.find(v => v.difficulty===difficulty);
        return d? d.name:difficulty.toString()
    }

    GetChartNoteCounts(chart_id: number) {
        if(chart_id in this.cache_chart_note_counts) {
            return this.cache_chart_note_counts[chart_id];
        }
        const r=this.ChartNoteCounts.find(v => v.mid==chart_id);
        if(r!==undefined) {
            this.cache_chart_note_counts[chart_id]=r;
        }
        return r
    }

    @action
    onDisplayFieldChange(field_key: string,checked: boolean) {
        const idx=this.DisplayFields.findIndex(v => v.name===field_key)
        if(idx!==-1) {
            this.DisplayFields[idx].is_def=checked;
        }
    }

    @action
    onDiffRangeFilterChange(new_val: number|number[]) {
        if(this.FilterSettings.diff_range===undefined) {
            this.FilterSettings.diff_range=this.MusicDiffRanges
        }
        if(!Array.isArray(new_val)) {
            new_val=[this.FilterSettings.diff_range[0],new_val]
        }
        this.FilterSettings.diff_range=new_val
    }

    @action
    onDiffTypeFilterChange(diff_type: number,checked: boolean) {
        if(this.FilterSettings.diff_types===undefined) {
            this.FilterSettings.diff_types=[]
        }
        if(checked) {
            if(!this.FilterSettings.diff_types.includes(diff_type)) {
                this.FilterSettings.diff_types.push(diff_type)
            }
        } else {
            if(this.FilterSettings.diff_types.includes(diff_type)) {
                this.FilterSettings.diff_types=this.FilterSettings.diff_types.filter(v => v!=diff_type)
            }
        }
    }

    @action
    onMusicTitleFilterChange(new_val: string) {
        this.FilterSettings.music_title=new_val;
    }

    @action
    onMusicLyristFilterChange(new_val: string) {
        this.FilterSettings.music_lyrist=new_val;
    }

    @action
    onMusicComposerFilterChange(new_val: string) {
        this.FilterSettings.music_composer=new_val;
    }

    @action
    onMusicArrangerFilterChange(new_val: string) {
        this.FilterSettings.music_arranger=new_val;
    }

    @action
    onOrderByChange(new_val: string|null) {
        if(this.OrderBy==new_val) {
            if(this.Order=="desc") {
                this.state.order_by=undefined;
                this.state.order=undefined;
            } else {
                this.state.order="desc";
            }
        } else {
            this.state.order_by=new_val;
            this.state.order=undefined;
        }
    }

    @action
    private fetchMusicApCount=() => {
        if(this.xhr!=null) return;

        this.xhr=$.ajax(aroute(this.settings.end_point,'api.music.fetch_music_ap_count'),{
            data: {},
            method: 'POST',
        });

        this.xhr.done((res) => runInAction(() => {
            if(res.result.clear_counts) {
                this.state.clear_counts=unpackStruckData(res.result.clear_counts);
            }
        })).fail(
            (xhr,status) => onXhrError(xhr,status)
        ).always(action(() => {
            this.xhr=null;
        }));
    }

    @action
    unpackData=() => {
        if(this.settings.data.musics) {
            this.state.musics=unpackStruckData(this.settings.data.musics);
        }
        if(this.settings.data.clear_counts) {
            this.state.clear_counts=unpackStruckData(this.settings.data.clear_counts);
        }
        if(this.settings.data.charts) {
            this.state.charts=unpackStruckData(this.settings.data.charts);
        }
        if(this.settings.data.display_fields) {
            this.state.display_fields=unpackStruckData(this.settings.data.display_fields);
        }
        if(this.settings.data.chart_note_counts) {
            this.state.chart_note_counts=unpackStruckData(this.settings.data.chart_note_counts);
        }
        if(this.settings.data.chart_difficulty_names) {
            this.state.chart_difficulty_names=unpackStruckData(this.settings.data.chart_difficulty_names);
        }
    }

    private readonly saveState=() => {
        this.container.dataset.state=JSON.stringify(this.state);
    };
}