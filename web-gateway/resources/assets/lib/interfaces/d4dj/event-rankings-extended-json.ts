import { CommonExtendedJson } from "./common-extended-json";

interface EventStoryData {
    id: number;
    seq: number;
    data: string;
}

interface RaidRankingBossesData {
    id: number;
    eventId: number;
    bossId: number;
    seq: number;
    point: number;
    rank: number;
    userId: number;
    createdTime: Date;
    updateTime: Date;
}

interface RaidRankingUserData {
    displayName: string;
}

interface RaidRankingData {
    bosses: RaidRankingBossesData[];
    users: RaidRankingUserData[]
}

interface EventExtData {
    is_growth: boolean;
}

interface EventRankingsExtendedJson extends CommonExtendedJson {
    story_data: EventStoryData[];
    raid_rankings: RaidRankingData | null;
    ext: EventExtData;
}

export { EventRankingsExtendedJson, RaidRankingData }