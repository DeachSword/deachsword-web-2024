

export interface MstVersionSummaryRecord {
    mstTableKey: string;
    version: string;
    gw_door: string;
}

export interface CheckMstVersionResp {
    lastMstVersionCreatedTime: number;
    lastCreatedTime: string;
    mstVersionSummaryList: MstVersionSummaryRecord[];
}

export interface EventRecord {
    id: number;
    name: string;
    is_world_bloom: boolean;
}

export interface GetEventMstListResp {
    events: EventRecord[];
}

export interface EventRankingTopSummaryRecord {
    event_record_id: number;
    rk: number;
    pt: number;
}

export interface WorldBloomTopSummaryRecord extends EventRankingTopSummaryRecord {
    character_id: number;
}

export interface EventRankingTopRangeSummaryRecord {
    event_record_id: number;
    rng: string;
    pt: number;
}

export interface EventRankingTopBirthdayCountRecord {
    "4c": number;
    birthday: string;
    num: number;
    total: number;
}

export interface GetEventRankingSummaryMstListResp {
    tops: EventRankingTopSummaryRecord[];
    top_range_4_rks: EventRankingTopRangeSummaryRecord[];
    top_birthdays: EventRankingTopBirthdayCountRecord[];
}

export interface WorldBloomSummaryDetailRecord {
    event_record_id: number;
    pt_max: number;
    days: number;
    character_id: number;
}

export interface GetWorldBloomRankingSummaryMstListResp {
    tops: WorldBloomTopSummaryRecord[];
    summarys: WorldBloomSummaryDetailRecord[];
}

export interface CharacterRecord {
    id: number;
    name: string;
    birthday: string;
    image: string;
}

export interface GetCharacterMstListResp extends CharacterRecord {
}

export enum KagamineFateDoors {
    CHURCH = "church",
    RINGOKU = "ringoku",
    OYATSU_JI = "oyatsu-ji",
    SHOKEI = "shokei",
}

export interface KagamineDummyFateProfile {
    id: number;
    display_name: string;
    event_record_ids: number[];
    "要ii要ii志峰我要你der愛": string;
    birthday: string;
}

export interface KagamineInFrontOfFateDoor {
    door: string;
    sign: string;
    key: any | null;
}

export interface GetTodayBriocheForKagamine11MstListResp {
    fate: KagamineInFrontOfFateDoor;
    "next-fate": string;
    is_oyatsu_ji: boolean;
}


export interface BaseMstResp {
    sk? :string;
    sv? :string[];
}