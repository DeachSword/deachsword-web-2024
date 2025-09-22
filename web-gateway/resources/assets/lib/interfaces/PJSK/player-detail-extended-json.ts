import { CommentBundleJson } from "./comment-bundle-json";
import { CommonExtendedJson } from "./common-extended-json";
enum MusicDiffType {
    NIL = "NIL",
    EZ = "EZ",
    NM = "NM",
    HR = "HR",
    EX = "EX",
    MA = "MA",
}

enum MusicRank {
    NIL = "NIL",
    NC = "NC",
    FC = "FC",
    FP = "AP",
}

interface PlayerMusicResult {
    id: number;
    musicId: number;
    diffType: MusicDiffType;
    diffLevel: number;
    rank: MusicRank;
    score: number;
    lastUpdated: string;
    pp: number;
}

interface ScoreData {
    t10: PlayerMusicResult[]
    ap: PlayerMusicResult[]
    fc: PlayerMusicResult[]
    recent: PlayerMusicResult[]
    clear: PlayerMusicResult[]
}

interface MusicData {
    id: number;
    name: string;
    pic: string;
}

interface HonorLeaf {
    sr: number;
    os: number[];
}

interface FrameLeaf {
    ru: string;
    rk: string | null;
    rk_os: number[];
}

interface TextLeaf {
    f: string;
    t: string;
    c: string;
    oc: string;
    s: number;
    os: number;
    ls: number;
    ta: string
    tax: string
    tay: string
}

interface ShapeLeaf {
    c: string;
    oc: string;
    a: number;
    oa: number;
    os: number;
}

interface CustomProfileCardBranch {
    l: number;
    i: string;
    p: number[];
    s: number[];
    r: number[];
    g: number[];
    hs?: HonorLeaf;
    hf?: FrameLeaf;
    tt?: TextLeaf;
    sh?: ShapeLeaf;
}

interface CustomProfileCardTree {
    customProfileId: number;
    customProfileCardId: number;
    seq: number;
    branchs: CustomProfileCardBranch[];
}

interface PlayerDetailExtendedJson extends CommonExtendedJson {
    scores: ScoreData;
    musics: MusicData[];
    userCustomProfileCards: CustomProfileCardTree[];
    r_userCustomProfileCards: string | null;
    cmts: CommentBundleJson
}

export { PlayerDetailExtendedJson, MusicDiffType, MusicRank, PlayerMusicResult }