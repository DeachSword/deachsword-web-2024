import { TStruck } from "utils/struck_unpack";

export interface SongData {
    song_name: string;
    artist_name: string;
    song_hiragana_name: string;
    sakushi: string;
    sakukyoku: string;
    syuukyoku: string;
    open_condition: string;
    open_dlc: string;
}


export interface SongDetailExtendedJson {
    song_data: TStruck<SongData>
}