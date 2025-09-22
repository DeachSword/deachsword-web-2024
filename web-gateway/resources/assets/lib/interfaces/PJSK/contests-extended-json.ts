import { CommonExtendedJson } from "./common-extended-json";

enum SekaiStageState {
    NotReady,
    Open,
    Closed,
    TestOnly = 11
}

interface SekaiStageEnemyData {
    sseid: number;
    sswid: number;
    name: string;
    pic: string;
    desc: string;
    refs: string;
    sse_killed_total?: number;
}

interface SekaiStageWaveData {
    sswid: number;
    ssid: number;
    name: string;
    desc: string;
    max_kills: number;
    ssenemys: SekaiStageEnemyData[] | null;
}

interface SekaiStageInitData extends SekaiStageExtData {
    ssid: number;
    sstate: SekaiStageState;
    sswaves: SekaiStageWaveData[];
}

interface SekaiStageExtData {
    ssekilleds: number[];
}

interface ContestsExtendedJson extends CommonExtendedJson {
    ssinit: SekaiStageInitData;
}

export { ContestsExtendedJson, SekaiStageExtData, SekaiStageState, SekaiStageEnemyData }