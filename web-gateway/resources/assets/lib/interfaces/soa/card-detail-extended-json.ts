import { TStruck } from "utils/struck_unpack";
import { CommonWithMstExtendedJson } from "./common-extended-json";

export interface CardStory {
    step: number;
    story: string;
}

export interface CardDetailExtendedJson extends CommonWithMstExtendedJson {
    data: {
        cards: TStruck<any>
        card_storys: TStruck<CardStory>
        card_display_values: TStruck<any>
        skills: TStruck<any>
        arts: TStruck<any>
        protector_skills: TStruck<any>
        set_effect_series: TStruck<any>
        card_others: TStruck<any>
        card_evolutions: TStruck<any>
        items: TStruck<any>
    }
}
