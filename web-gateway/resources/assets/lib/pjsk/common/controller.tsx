
import { action,autorun,computed,makeObservable,observable } from "mobx";
import { parseJson } from "utils/json";

interface LocalStorage {
    read_announce_ids?: number[];
}

const localStorageKey='sekaiCommon';

interface State {
    is_open_announce?: boolean;
    seq?: number;
}

export default class Controller {
    @observable state: State;
    @observable common_state: LocalStorage={};
    @observable settings: PJSKAnnouncement[];

    private initialized=false;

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

        this.settings=parseJson<PJSKAnnouncement[]>("json-sekai-announcements");

        this.state=state;

        makeObservable(this);
        this.initialize()

        $(document).on('turbolinks:before-cache',this.saveState);
    }

    private readonly saveState=() => {
        this.container.dataset.state=JSON.stringify(this.state);
    };

    @action
    initialize() {
        if(this.initialized) return;

        const saved=localStorage.getItem(localStorageKey);
        if(saved!=null) {
            try {
                // TODO: validate props
                const json=JSON.parse(saved) as LocalStorage;

                this.CommonState.read_announce_ids=json.read_announce_ids;
            } catch(_error) {
                console.error('invalid json in localStorage');
                localStorage.removeItem(localStorageKey);
            }
        }

        autorun(() => {
            const props: LocalStorage={
                ...this.CommonState,
            };
            localStorage.setItem(localStorageKey,JSON.stringify(props));
        });


        this.initialized=true;
    }

    @computed
    get CommonState() {
        return this.common_state;
    }

    @computed
    get IsOpenAnnounce() {
        if(this.Announce===undefined) {
            return false;
        }
        if(this.CommonState.read_announce_ids?.includes(this.Announce.id)) {
            this.state.seq=this.Seq+1;
            return false;
        }
        return true;
    }

    @computed
    get Seq() {
        return this.state.seq??0;
    }

    @computed
    get Announce() {
        return this.settings.length===0 || this.Seq>=this.settings.length? undefined:this.settings[this.Seq];
    }

    @action
    OnAnnounceClose() {
        this.state.is_open_announce=false;
        if(this.Announce===undefined) {
            return false;
        }
        if(this.common_state.read_announce_ids===undefined) {
            this.common_state.read_announce_ids=[];
        }
        this.common_state.read_announce_ids=[...this.common_state.read_announce_ids,this.Announce.id]

    }
}