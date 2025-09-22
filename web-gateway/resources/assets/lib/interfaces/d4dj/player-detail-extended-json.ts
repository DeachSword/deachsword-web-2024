import { CommonExtendedJson } from "./common-extended-json";

interface ChartClearInfo {
    id: number;
    music_id: number;
    difficulty: number;
    lv: number;
    score: number;
    max_combo: number;
    clear_count: number;
    solo_score: number;
    clear_rank: number;
    technical_score: number;
}

interface PlayerDetailData {
    id: number;
    chartClearInfo: {[key: string]: ChartClearInfo} | null;
}

interface MusicData {
    id: number;
    name: string;
    bpm: number;
    pic: string;
    preview: string;
}

interface MusicDataV2 {
    name: string;
    over: boolean;
}

interface AllMusicData {
    musics:  { [key: number]: MusicDataV2 };
    musicIds: number[];
    chartIdsByGroup: { [key: string]: number[] };
}

interface PlayerDetailExtData {
    all_music: AllMusicData;
    over_music: null;
}

interface PlayerDetailExtendedJson extends CommonExtendedJson {
    player: PlayerDetailData;
    music_data: MusicData[];
    ext: PlayerDetailExtData
}

export { PlayerDetailExtendedJson, MusicData, ChartClearInfo }