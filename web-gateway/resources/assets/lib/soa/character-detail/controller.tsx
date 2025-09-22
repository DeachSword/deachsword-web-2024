import { CharacterDetailExtendedJson, CleanStory } from "interfaces/soa/character-detail-extended-json";
import { action, computed, makeObservable, observable, runInAction } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import { FavCharacterResp } from "interfaces/soa/api-fav-character";
import { onXhrError } from "utils/ajax";
import DsEncryptionV3 from "models/ds/DsEncryptionV3";


interface State {
    storys: string[];
    cleanStorys: CleanStory[];
}

export default class Controller {
    @observable state: State;
    @observable settings: CharacterDetailExtendedJson;
    @observable private favCharaXhr: JQuery.jqXHR<ApiResp<FavCharacterResp>> | null = null;

    constructor(private container: HTMLElement, newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            state = {
                storys: [],
                cleanStorys: []
            };
        }
        const _settings = parseJson<CharacterDetailExtendedJson>('json-character-detail');

        this.state = state;
        this.settings = _settings

        setI18n(this.settings.i18n)
        this.DecodeStoryChunk();
        this.DecodeCleanStoryChunk();
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @computed
    get HasFavorite() {
        return this.settings.data.hasFavorite;
    }

    @computed
    get HasStory() {
        return this.settings.data.storyChunks.length > 0;
    }

    @computed
    get HasCleanStory() {
        return this.settings.data.cleanStoryChunks.length > 0;
    }

    @computed
    get StoryTexts() {
        return this.state.storys;
    }

    @computed
    get CleanStorys() {
        return this.state.cleanStorys;
    }

    public GetMedia(seq: number) {
        return this.settings.data.medias[seq];
    }

    @action
    private DecodeStoryChunk() {
        let SELF_KEY = Array.from([
            127, 45, 32, 21, 10, 98, 97, 84, 7, 5, 54, 201, 31, 5, 19, 33,
            247, 49, 125, 54, 111, 71, 69, 58, 54, 210, 100, 44, 34, 5, 19, 53
        ]);

        const pk = Buffer.from(SELF_KEY);
        const encV3 = new DsEncryptionV3("SINoALICE", "DSDB", "CHARASTORY", pk);
        if (this.HasStory) {
            this.settings.data.storyChunks.forEach(chunk => {
                const t = encV3.Decode(chunk);
                this.state.storys.push(t);
            });
        }
    }

    @action
    private DecodeCleanStoryChunk() {
        const pk = Buffer.from([
            167, 85, 134, 248, 94, 203, 44, 42, 186, 171, 145, 236, 75, 5, 19, 119,
            88, 63, 153, 70, 243, 115, 130, 70, 224, 242, 95, 5, 94, 5, 19, 170
        ]);
        const encV3 = new DsEncryptionV3("SINoALICE", "DSDB", "CLEANSTORY", pk);
        if (this.HasCleanStory) {
            this.settings.data.cleanStoryChunks.forEach(chunk => {
                const t = encV3.Decode(chunk);
                const d = JSON.parse(t) as CleanStory;
                this.state.cleanStorys.push(d);
            });
        }
    }

    @action
    public doFavoriteCharacter() {
        if (this.favCharaXhr != null) return;

        this.favCharaXhr = $.ajax(this.settings.end_point['soa-api.character.favorite'], {
            data: {},
            method: 'POST',
        });
        this.favCharaXhr.done((res) => runInAction(() => {
            if (res.result.success) {
                this.settings.data.hasFavorite = true;
            }
        })).fail(
            (xhr, status) => onXhrError(xhr, status)
        ).always(action(() => {
            this.favCharaXhr = null;
        }));
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}