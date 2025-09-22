import { CommonExtendedJson } from "./common-extended-json";

interface GachaDrawOption {
    id: number;
    draw_amount: number;
    stock_id: number;
    stock_amount: number;
}

interface GachaData {
    id: number;
    name: string;
    draw_opt: GachaDrawOption[];
}

interface StockData {
    id: number;
    name: string;
}

interface GachaDetailExtendedJson extends CommonExtendedJson {
    gacha_data: GachaData;
    stock_data: {[key: string]: StockData};
}

export { GachaDetailExtendedJson, GachaDrawOption }