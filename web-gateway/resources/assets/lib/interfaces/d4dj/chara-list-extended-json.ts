import { CommonExtendedJson } from "./common-extended-json";

interface Chara {
}

interface CharaFavInfo {
    fav_count: {  [key: string]: number };
    fav_self: string[];
    can_fav: boolean;
}

interface CharaExtendedJson extends CommonExtendedJson {
    chara_data: Chara[]
    fav_data: CharaFavInfo;
}

export { CharaExtendedJson, CharaFavInfo }