import { TStruck } from "utils/struck_unpack";
import { CommonWithMstExtendedJson } from "./common-extended-json";

interface CharacterData {
    name?: string
    img?: string
    url?: string
    characterUniqueName?: string
    disableStanding?: boolean
    isAvailable?: boolean
}

export interface CharacterListExtendedJson extends CommonWithMstExtendedJson {
    data: {
        characters: TStruck<CharacterData>
    }
}