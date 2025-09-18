# -*- coding: utf-8 -*-

import time
from .model import ApiStatusError
import io


class Service:
    def __init__(self):
        pass

    """ Inin Service"""

    def InitService(self, DeviceId, AppVersionString):
        AppVersionString = self.getCacheAppVersionString(self.region, AppVersionString)
        self.BaseReq = [
            None,  # Session
            1,  # OS
            AppVersionString,
            DeviceId,
        ]
        self.DeviceReq = ["", "", DeviceId]

        self.DeviceId = DeviceId
        self.AppVersionString = AppVersionString
        time_rst = 60 * 60
        timer_uni_key = f"{self.region}_{AppVersionString}"
        timer = self.getCacheData(".data", timer_uni_key, timeout=time_rst)
        try:
            initRsp, baseRsp = self.MakeInitServiceReq(
                "/IInitService/InitializeAsync",
                self.DeviceReq,
                [
                    "MainServerBaseUrl",
                    "ResourceBaseUrl",
                    "AppStoreUrl",
                    "IsAppleReview",
                ],
            )
            self.MainServiceHost = initRsp["MainServerBaseUrl"]
            if initRsp["MainServerBaseUrl"] is not None:
                self.saveCacheMainServiceHost(self.region, initRsp["MainServerBaseUrl"])
                self.MainServiceHost = initRsp["MainServerBaseUrl"]
            if initRsp["ResourceBaseUrl"] is not None:
                self.saveCacheResourceBaseUrl(self.region, initRsp["ResourceBaseUrl"])
                self.ResourceBaseUrl = initRsp["ResourceBaseUrl"]
            return (initRsp, baseRsp)
        except ApiStatusError as err:
            if err.code == 106:
                # 維護
                pass
            else:
                raise err

        return False

    """ Login Service"""

    def Login(self, token, oneSignalId, useCache=True):
        self.token = token
        self.oneSignalId = oneSignalId
        LoginReq = [
            self.DeviceReq,
            token,
            oneSignalId,
            # None
        ]
        # if self.region == 'tw':
        #    LoginReq[2] = None  # 台服被ban
        ses = self.getCacheSessionByToken(token)
        if ses is not None and useCache:
            self.BaseReq[0] = ses
            return True
        else:
            self.BaseReq[0] = None
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/ILoginService/LoginAsync",
            LoginReq,
            ["UserToken", "PlayerId", "DownloadFileFilter"],
        )
        self.PlayerId = loginRsp["PlayerId"]
        self.BaseReq[0] = baseRsp["Session"]
        self.Revision = baseRsp["Revision"]
        self.Hash = baseRsp["Hash"]
        if self.Hash is not None:
            self.saveCacheServerRevisionHash(self.region, self.Hash)
        self.saveCacheSessionByToken(token, baseRsp["Session"])
        return True

    def CreateUserAndLoginAsync(self, oneSignalId: str = None):
        LoginReq = [self.DeviceReq, oneSignalId]
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/ILoginService/CreateUserAndLoginAsync",
            LoginReq,
            ["UserToken", "PlayerId", "DownloadFileFilter"],
        )
        return loginRsp

    """ Music Service"""

    def GetHiddenMusicAsync(self, musicIds: list):
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/IMusicService/GetHiddenMusicAsync", musicIds
        )
        return loginRsp

    def GetMusicInfoAsync(self, musicId: int):
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/IMusicService/GetMusicInfoAsync", musicId
        )
        return loginRsp

    """ DJBoothServiceClient"""

    def AddScoreLog(self, playIdx: int, stampId: int, comment: str):
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/IDJBoothService/AddScoreLogAsync", [playIdx, stampId, comment]
        )
        return loginRsp

    def GetScoreLog(self, playIdx: int):
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/IDJBoothService/GetScoreLogAsync", playIdx, ScoreLogResponse
        )
        return loginRsp

    def GetUserClub(self, targetUserIdx: int):
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/IDJBoothService/GetUserClubAsync", targetUserIdx, UserClubResponse
        )
        return loginRsp

    """ Friend Service"""

    def GetUserIdFromPlayerId(self, playerId: str):
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/IFriendService/GetUserIdFromPlayerIdAsync", playerId
        )
        return loginRsp

    def GetUserDetailProfile(self, targetUserIdx: int):
        loginRsp, baseRsp = self.MakeMainServiceReq(
            "/IFriendService/GetUserDetailProfileAsync",
            targetUserIdx,
            UserDetailProfile,
        )
        return loginRsp

    """ User Service"""

    def GetFullUserInfo(self):
        i = [
            ["Profile", UserProfile],
            [
                "Inventory",
                [
                    "Cards",
                    "Stocks",
                    "ClubItems",
                    "Stamps",
                    "Honors",
                    "Musics",
                    "Movies",
                    "DuplicateCards",
                    "ConvertedRewards",
                    "Clothes",
                ],
            ],
            "Voltage" "MainDeckId",
            "UserDecks",
            "UnitLevels",
            "ClubDecks",
            "ClubVisualDeckId",
            "ClubEffectDeckId",
            "ClubFormationId",
            "Episodes",
            "CharacterClothes",
            "FavoriteStamps",
            "ChartClearInfos",
            "MusicFavoriteDecks",
            "TutorialPhase",
            "ParameterLevels",
            "LiveSEs",
        ]
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IUserService/GetFullUserInfoAsync", None, i
        )
        self.Profile = infoRsp["Profile"]
        print(f'成功登入: {self.Profile["Id"]}')
        return infoRsp

    def ProcessTutorialPhaseAsync(self, phase: int = 1010):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IUserService/ProcessTutorialPhaseAsync", phase
        )
        return infoRsp

    """ Event Service"""

    def GetEventInfo(self, eventId: int = 1):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IEventService/GetInfoAsync",
            eventId,
            [
                "EventData",
                "AffectedStocks",
                "LastRewardRequiredPoints",
                "MissionRewardCount",
            ],
        )
        return infoRsp

    def GetEventRankings(self, eventId: int = 1):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IEventService/GetRankingsAsync",
            eventId,
        )
        resp = {"_keys": []}
        for i in infoRsp.keys():
            a, b = i
            _k = a
            if b != 0:
                _k = f"{a}_{b}"
            resp[_k] = infoRsp[i]
            resp["_keys"].append(i)

        return resp

    def GetActiveBossesAsync(self, eventId: int):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IEventRaidService/GetActiveBossesAsync",
            eventId,
            [
                [
                    "Bosses",
                    [
                        [
                            "BossId",
                            "Number",
                            "Hp",
                            "Rank",
                        ]
                    ],
                ],
                "TotalDefeatCount",
                "TodayAttackCounts",
            ],
        )
        resp = infoRsp
        return resp

    def GetRaidBossRankingAsync(self, bossId: int, number: int):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IEventRaidService/GetRankingAsync", [bossId, number], []
        )
        resp = infoRsp
        return resp

    def GetParticipatedBossesAsync(self, eventId: int):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IEventRaidService/GetParticipatedBossesAsync", eventId, []
        )
        resp = infoRsp
        return resp

    """ Home Service"""

    def GetHomeData(self):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IHomeService/GetHomeDataAsync", [], []
        )
        return infoRsp

    def GetAllInformation(self):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IHomeService/GetAllInformationAsync", None, []
        )
        return infoRsp

    def GetInformationAsync(self, id: int):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IHomeService/GetInformationAsync", id, []
        )
        return infoRsp

    """ Rave Service"""

    def GetRaveEventRanking(self, eventId: int = 88):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IEventRaveService/GetRankingAsync", eventId, []
        )
        return infoRsp

    def GetShiftInfo(self, eventId: int, shiftId: int):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IEventRaveService/GetShiftInfoAsync",
            [eventId, shiftId],
            [
                "AudienceCount",
                "CurrentMusicIds",
                "NextMusicIds",
                "CurrentMemberTrendIds",
                "NextMemberTrendIds",
                "TierRank",
            ],
        )
        return infoRsp

    """ Gacha Service"""

    def GetGachaStatusAsync(self):
        infoRsp, baseRsp = self.MakeMainServiceReq(
            "/IGachaService/GetStatusAsync", None
        )
        return infoRsp


UserProfile = [
    "Id",
    "PlayerId",
    "Nickname",
    ["Level", ["Value", "Exp"]],
    "Honors",
    "Comment",
    "ProfileCard",
    "HighScoreRating",
    "LastLoginAt",
]
Deck = ["DeckId", "Name", "CardIds"]
UserDetailProfile = [
    ["Profile", UserProfile],
    ["MainDeck", Deck],
    "Cards",
    "ChartClearInfos",
    "FriendStatus",
    "ClubEffectItems",
    "MusicWishlists",
    "ProfileDisables",
    "ParameterLevels",
]
DJBoothScoreLog = [
    #'Id',
    "SetlistTitle",
    ["Profile", UserProfile],
    "ChartIds",
    "ClearInfo",
    "StampId",
    "CreatedAt",
    "Comment",
]
ScoreLogResponse = [["DJBoothScoreLog", [DJBoothScoreLog]], "NewBorder"]
Club = ["Items", "FormationId"]
UserClubResponse = [
    ["Profile", UserProfile],
    ["MainDeck", Deck],
    ["Club", Club],
    "LikeAvailable",
    "Medleys",
    "HasNewScoreLog",
]
