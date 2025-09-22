
interface CardFavResp {
    favouriteCount: number;
}

interface CharaFavResp {
    favouriteCount: number;
}

interface GachaCard {
    id: number;
    name: string;
    rarity: number;
    gacha_message: string;
    is_pickup: boolean;
}

interface GachaExecResults {
    cards: GachaCard[];
    cardHtml: {[key: string]: string};
}

interface GachaExecResp {
    id: number;
    name: string;
    result: GachaExecResults
}

export {
    CardFavResp,
    CharaFavResp,
    GachaExecResp,
    GachaCard
}