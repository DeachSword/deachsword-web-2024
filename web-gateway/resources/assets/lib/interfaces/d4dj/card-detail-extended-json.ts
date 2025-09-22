import { CommonExtendedJson } from "./common-extended-json";

interface CardDataExtendedJson {
    id: number;
    max_params: number[];
    skill_name: string;
    skill_params: { [key: string]: number };
    is_fav: boolean;
    fav_count: number;
    can_fav: boolean;
    story_title: string | null;
}

enum Ways2GetType {
    None = 0,
    EventPointReward = 1,
    LoginBonusReward = 2,
    Debug = 3,
    CommGacha = 5,
    Gacha = 7,
    ExchangeShop = 13,
}

interface Ways2GetBase {
    type: Ways2GetType
}

interface Ways2GetAdditionalAttributes {
    id: number;
    ids: number[];
    name: string;
    img?: string;
    url?: string;
    text?: string;
}


interface CardDetailExtendedJson extends CommonExtendedJson {
    card_data: CardDataExtendedJson;
    story_data: string | null;
    ways2get: Ways2GetBase[];
}

export { Ways2GetBase, Ways2GetType, CardDetailExtendedJson }

type Ways2GetExt = Ways2GetBase
    & Ways2GetAdditionalAttributes;
export default Ways2GetExt;

type Ways2GetForCommIncludes = Required<Pick<Ways2GetExt,
    | 'type'
    | 'id'
    | 'name'
    | 'img'
    | 'url'
    | 'text'
>>;

type Ways2GetForDebugIncludes = Required<Pick<Ways2GetExt,
    | 'type'
    | 'ids'
>>;

export type Ways2GetComm = Ways2GetForCommIncludes;

export type Ways2GetDebug = Ways2GetForDebugIncludes;