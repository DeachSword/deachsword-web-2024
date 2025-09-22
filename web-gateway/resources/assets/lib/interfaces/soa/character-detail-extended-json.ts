import { CommonExtendedJson } from "./common-extended-json";

export interface CleanStory {
    st: string;
    im: number;
    vo: number;
}

interface CharacterDetailData {
    hasFavorite: boolean;
    storyChunks: string[][];
    cleanStoryChunks: string[][];
    medias: string[];
}

export interface CharacterDetailExtendedJson extends CommonExtendedJson {
    data: CharacterDetailData
}