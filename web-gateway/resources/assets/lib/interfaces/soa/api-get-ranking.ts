
export interface TRankingDetail {
    id: number;
    gid: number;
    name: string;
    ranking: number;
    ranking4Term: number;
    point: number;
    timeTeam: string;
    leagueId: number;
}

export interface MainBattleLog {
    id: number;
    guildDataIdA: number;
    guildDataIdB: number;
    guildNameA: string;
    guildNameB: string;
    leagueId: number;
    rankingA: number;
    rankingB: number;
    totalGuildPointA: number;
    totalGuildPointB: number;
}

export interface GuildRankingDetail extends TRankingDetail {
    mainBattleLog: MainBattleLog | null;
}

export interface GetRankingResp {
    mainBattleTeams?: MainBattleLog[],
    rankings: TRankingDetail[] | null,
    ext: {
        region: string,
        eventId: number,
        sesId: string,
    } | null,
    e: GetRankingException | undefined
}

export interface GetGuildRankingResp {
    rankings: { [key: number]: GuildRankingDetail } | null,
    ext: {
        hasNext: boolean,
        all: number
    } | null,
    e: GetRankingException | undefined
}

export interface GetRankingException {
    code: number,
    message: string,
    metadata: any
}