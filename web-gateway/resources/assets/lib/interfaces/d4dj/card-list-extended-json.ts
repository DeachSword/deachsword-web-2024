import { CommonExtendedJson } from "./common-extended-json";

interface Card {
    id: number;
    can_fav: boolean;
    is_fav: boolean;
    fav_count: number;
}

interface CardV2 {
    id: number;
    ra: number;
    na: string;
    at: number;
    ch: number;
    sn: string;
    mp: number[];
    st: Date;
    et: Date;
    ic: string;
    fa: boolean;
    fc: number;
}

interface Character {
    nm: string;
    du: number;
}

interface CardRarity {
    brs: number[];
    prs: number[];
    mls: number[];
    nm: string;
}

interface DjUnit {
    na: string;
    sna: string;
}

interface Attribute {
    na: string;
}

interface CardListExtendedJson extends CommonExtendedJson {
    cards: Card[]
}

interface CardListV2ExtendedJson extends CommonExtendedJson {
    cards: CardV2[]
    characters: {[key: number]: Character}
    raritys: {[key: number]: CardRarity}
    units: {[key: number]: DjUnit}
    attributes: {[key: number]: Attribute}
    server_time: Date
}


export { CardListExtendedJson, CardListV2ExtendedJson, Card, CardV2 }