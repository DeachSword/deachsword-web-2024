import { CommonExtendedJson } from "./common-extended-json";

interface EventNav {
    newer: number | null;
    older: number | null;
}

interface GvgEventData {
    eventId: number | null,
    navigation: EventNav | null,
    event_unlock: boolean,
    rankings: number[];
    leagues: number[];
}

export interface GvgRankingExtendedJson extends CommonExtendedJson {
    data: GvgEventData
}
