
import { CommonWithEncV4ExtendedJson } from "interfaces/ensemble/common-extended-json";
import { SongData, SongDetailExtendedJson } from "interfaces/ensemble/song-detail-json";
import { action, computed, makeObservable, observable } from "mobx";
import DsEncryptionV4 from "models/ds/DsEncryptionV4";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import { unpackStruckData } from "utils/struck_unpack";


interface State {
    song_data?: SongData|undefined
}

export default class Controller {
    @observable state: State;
    @observable settings: CommonWithEncV4ExtendedJson;
    @observable extendedData: SongDetailExtendedJson;

    constructor(private container: HTMLElement, newBody: HTMLElement) {
        let state: State|null=null;
        try {
            state=JSON.parse(this.container.dataset.state??'null') as (State|null);
        } catch {
            // Do nothing if failed parsing.
        }

        if(state==null) {
            state={};
        }
        const _settings=parseJson<CommonWithEncV4ExtendedJson>('json-song-detail');

        this.state=state;
        this.settings=_settings
        this.extendedData = new DsEncryptionV4().Decode(this.settings.ev4);
        this.unpackData()
        
        setI18n(this.settings.i18n)
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    destroy() {
        this.saveState();
        $(document).off('turbolinks:before-cache',this.saveState);
    }

    @computed
    get getSongName() {
        return this.state.song_data?.song_name
    }

    @computed
    get getArtistName() {
        return this.state.song_data?.artist_name
    }

    @computed
    get getSongHiraganaName() {
        return this.state.song_data?.song_hiragana_name
    }

    @computed
    get getSakushiName() {
        return this.state.song_data?.sakushi
    }

    @computed
    get getSakukyokuName() {
        return this.state.song_data?.sakukyoku
    }

    @computed
    get getSyuukyokuName() {
        return this.state.song_data?.syuukyoku
    }

    @action
    unpackData=() => {
        if(this.extendedData.song_data) {
            
            this.state.song_data=unpackStruckData(this.extendedData.song_data);
            console.log( this.state.song_data);
        }
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}