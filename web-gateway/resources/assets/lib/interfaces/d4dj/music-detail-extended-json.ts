import { CommonExtendedJson } from "./common-extended-json";

interface ChartScore {
    userId: string;
    score: number;
    maxCombo: number;
    soloScore: number;
    clearRank: number;
    displayName: string | null;
    region: string;
    profile: string;
}

interface ChartInfo {
    id: number;
    difficulty: number;
    level: number;
    overrideLevel: string | null;
    score: ChartScore[]
}

interface MusicData {
    id: number;
    name: string;
    pic: string;
    readName: string;
    lyrist: string;
    composer: string;
    arranger: string;
    bpm: number;
    startDate: number;
    endDate: number;
    hasMovie: boolean;
    charts: ChartInfo[];
    chartVer: string;
    preview_url: string;
    full_url: string | null;
    audioEnable: boolean;
    hca_key: string | null;
}

interface ClearInfo {
    total_count: number;
    ap_count: number;
    ag_count: number;
    pass_count: number;
}

interface MusicDetailExtendedJson extends CommonExtendedJson {
    music: MusicData;
    youtube_refs: { [key: string]: string };
    clear_info: ClearInfo;
}

export { MusicDetailExtendedJson, ChartInfo, ChartScore }