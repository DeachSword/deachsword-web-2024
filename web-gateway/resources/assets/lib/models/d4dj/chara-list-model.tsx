import { CharaExtendedJson, CharaFavInfo } from "interfaces/d4dj/chara-list-extended-json";
import { aroute } from "utils/ajax";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";

interface State {
    fav_info: CharaFavInfo,
}

export default class CharaListModel {
    state: State;
    private settings: CharaExtendedJson;

    constructor() {
        const _settings = parseJson<CharaExtendedJson>('json-character-list');

        this.state = {
            fav_info: _settings.fav_data
        }
        this.settings = _settings
        setI18n(_settings.i18n)
    }

    GetFavUrl4CharaId = (chara_id: string) => {
        return aroute(this.settings.end_point, 'api.characters.fav', {
            charaId: chara_id
        })
    }

    get FavCount() {
        return this.state.fav_info.fav_count
    }

    get CanFav() {
        return this.state.fav_info.can_fav
    }

    get FavSelf() {
        return this.state.fav_info.fav_self
    }
}