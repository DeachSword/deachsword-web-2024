import { TStruck } from "utils/struck_unpack";
import { CommonExtendedJson } from "./common-extended-json";

export interface MusicData {
    id: number;
    name: string;
    read_name: string;
    composer: string;
    lyrist: string;
    arranger: string;
    start_time: number;
    end_time: number;
    preview_url: string;
    bpm: number;
    is_hidden: boolean;
    category: number;
}

interface MusicListDataTreeV2 {
    music_list: MusicData;

}

export interface ClearCountData {
    chart_id: number;
    clear_rank: number;
    diff_type: number;
    count: number;
}

export interface ChartData {
    id: number;
    difficulty: number;
    level: string;
    mid: number;
}

export interface DisplayFieldData {
    name: string;
    is_def: boolean;
    group: number;
}

export interface ChartNoteCountData {
    mid: number;
    count: number;
}

export interface ChartDifficultyNameData {
    difficulty: number;
    name: string;
}

export interface MusicListV2ExtendedJson extends CommonExtendedJson {
    data: {
        musics: TStruck<MusicData>
        clear_counts: TStruck<ClearCountData>
        charts: TStruck<ChartData>
        display_fields: TStruck<DisplayFieldData>
        chart_note_counts: TStruck<ChartNoteCountData>
        chart_difficulty_names: TStruck<ChartDifficultyNameData>
    },
}