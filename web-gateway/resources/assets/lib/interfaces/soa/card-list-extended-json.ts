import { TStruck } from "utils/struck_unpack";
import { CommonWithMstExtendedJson } from "./common-extended-json";

interface CardDefaultAttributes {
    id: number;
    name: string;
    type: number;
    pic: string;
    rarity: number;
}

interface CardWeaponExt {
    atk: number;
    atk_m: number;
    def: number;
    def_m: number;
}

interface CardArmorExt {
    def: number;
    def_m: number;
}

interface CardArtExt {
}

type WeaponCard = CardDefaultAttributes & CardWeaponExt;
type ArmorCard = CardDefaultAttributes & CardArmorExt;
type ArtCard = CardDefaultAttributes & CardArtExt;

type CommonCard = WeaponCard | ArmorCard | ArtCard;
export { CommonCard, WeaponCard };

export interface CardType {
    name: string;
    includes: string[];
    excludes: string[];
    display_fields: string[];
}

export interface CardRarity {
    name: string;
    rarity: number;
}

export interface CardSort {
    name: string;
}

export interface CardListExtendedJson extends CommonWithMstExtendedJson {
    cards: CommonCard[]
    data: {
        cards: TStruck<CommonCard>
        card_types: TStruck<CardType>
        card_raritys: TStruck<CardRarity>
        card_sorts: TStruck<CardSort>
    }
}
