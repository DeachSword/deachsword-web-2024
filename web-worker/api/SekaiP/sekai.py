# -*- coding: utf-8 -*-
from random import randint
import json, ntpath, time, os, base64, hashlib
import asyncio
import traceback
import msgpack
import umsgpack
import hashlib


def loggedIn(func):
    def checkLogin(*args, **kwargs):
        if args[0].isLogin:
            return func(*args, **kwargs)
        else:
            print("Login failed")

    return checkLogin


class User(object):
    def __init__(self):
        self.domain = "https://mk-zian-obt-cdn.bytedgame.com"
        pass

    def userLogin(self, accessToken: str, region: str = "tw", authData: list = None):
        self.domain = "https://mk-zian-obt-cdn.bytedgame.com"
        # self.domain = 'https://mk-zian-obt-https.bytedgame.com'

        url = self.domain + "/api/user/auth?refreshUpdatedResources=False"

        accessToken_old = accessToken
        newToken = self.server.getCacheData("tokens", accessToken)
        if newToken is not None:
            accessToken = newToken

        hr = self.server.addHeaders({})
        np = self.server.addPayload({"accessToken": accessToken, "userID": 0})
        data = self.server.packData(np)
        r = self.server.postContent(url, headers=hr, data=data)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            userId = msg["userRegistration"]["userId"]
            self.userId = userId
            self.isLogin = True
            self.server.saveCacheData("system", "user.auth", json.dumps(msg), False)
            self.server.saveCacheData("system", "systemProfile", json.dumps(msg), True)
            return True
        elif r.status_code == 500:
            if authData is not None:
                sdkUserInfo = self.sdkLogin(authData[0], authData[1], authData[2])
                if sdkUserInfo["code"] == -1003:
                    raise EOFError(sdkUserInfo["message"])
                if "data" not in sdkUserInfo:
                    raise Exception(f"sdkUserInfo nil: {sdkUserInfo}")
                newToken = sdkUserInfo["data"]["access_token"]
                self.server.saveCacheData("tokens", accessToken_old, newToken)
                return self.userLogin(accessToken, region)
        print(f"--> POST {url}\n{data}\n{hr}\n------------")
        raise Exception(f"[ERROR] 登入失敗! (CODE: {r.status_code})\n" + str(msg))

    @loggedIn
    def getMasterData(self):
        url = self.domain + f"/api/suite/master"
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def getUserData(self):
        url = self.domain + f"/api/suite/user/{self.userId}"
        url2 = (
            self.domain
            + f"/api/suite/user/{self.userId}?isForceAllReload=false&name=user_colorful_pass"
        )
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def getUserProfile(self, userId: str):
        url = self.domain + f"/api/user/{userId}/profile"
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def getUserSupportEventProgress(self, userId: str):
        url = self.domain + f"/api/user/{userId}/support-event/1/progress"
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def updateTutorialStatus(self, status: str = "end"):
        url = self.domain + f"/api/user/{self.userId}/tutorial"
        hr = self.server.addHeaders({})
        np = self.server.addPayload({"tutorialStatus": status})
        data = self.server.packData(np)
        r = self.server.patchContent(url, headers=hr, data=data)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def refreshHome(self):
        url = self.domain + f"/api/user/{self.userId}/home/refresh"
        hr = self.server.addHeaders({})
        np = self.server.addPayload({"refreshableTypes": ["login_bonus"]})
        data = self.server.packData(np)
        r = self.server.putContent(url, headers=hr, data=data)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def getEventRanking(
        self, eventId: int, targetRank: int = 1, lowerLimit: int = 99, rType="TOP100"
    ):
        rType = rType.upper()
        url = (
            self.domain
            + f"/api/user/{self.userId}/event/{eventId}/ranking?rankingViewType={rType}"
        )
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def getEventRankingBorder(
        self, eventId: int, targetRank: int = 1, lowerLimit: int = 99, rType="TOP100"
    ):
        rType = rType.upper()
        url = self.domain + f"/api/event/{eventId}/ranking-border"
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    @loggedIn
    def getRankMatchSeasonRanking(
        self, eventId: int, targetRank: int = 1, lowerLimit: int = 99
    ):
        url = (
            self.domain
            + f"/api/user/{self.userId}/rank-match-season/{eventId}/ranking?rankingViewType=TOP100"
        )
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)


class System(object):
    def __init__(self):
        pass

    def getAssetBundleRealtime(self, bundleName: str, assetVersion="1.13.1"):
        systemProfile = self.server.getCacheData("system", "systemProfile")
        if systemProfile is not None:
            systemProfile = json.loads(systemProfile)
            assetVersion = systemProfile["assetVersion"]
        url = f"https://lf21-mkovscdn-sg.bytedgame.com/obj/rt-game-alisg/gdl_app_5245/Oversea/{assetVersion}/Release/online/ios/version?1701808607"
        r = self.server.getContent(url, headers={})
        if r.status_code == 200:
            version = r.text
            info = self.getAssetBundleInfo(version, assetVersion)
            version = assetVersion
            if bundleName:
                for bn in info["bundles"].keys():
                    if bn == bundleName:
                        downloadPath = info["bundles"][bn]["downloadPath"]
                        if "/" not in downloadPath:
                            print(
                                f"[PJSK][getAssetBundleRealtime] downloadPath error: {downloadPath}"
                            )
                            bundleName = info["bundles"][bn]["bundleName"]
                            downloadPath = f"{downloadPath}/{bundleName}"
                            print(
                                f"[PJSK][getAssetBundleRealtime] patch new downloadPath: {downloadPath}"
                            )
                        return self.getAssetBundle(version, downloadPath), info[
                            "bundles"
                        ][bn]
                return None, None
            else:
                return info, info["bundles"]
        raise EOFError(f"getAssetBundleRealtime failed: {r.status_code}")

    def getAssetBundle(self, version: str, downloadPath: str):
        dl_url = f"https://lf19-mkovscdn-sg.bytedgame.com/obj/sf-game-alisg/gdl_app_5245/AssetBundle/{version}/Release/online/{downloadPath}"
        r = self.server.getContent(dl_url, headers={})
        if r.status_code == 200:
            return self.decodeSekaiEncFile(r.content)
        return None

    def getRealtimeSystemData(self):
        url = self.domain + "/api/system"
        hr = {
            "User-Agent": "UnityPlayer/2019.4.19f1c1 (UnityWebRequest/1.0, libcurl/7.52.0-DEV)",
            "Content-Type": "application/octet-stream",
            "Accept": "application/octet-stream",
            "X-Unity-Version": "2019.4.19f1c1",
        }
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)

    def getAssetBundleInfo(self, overseaVer: str = "40", ver="1.9.1"):
        url = f"https://lf16-mkovscdn-sg.bytedgame.com/obj/sf-game-alisg/gdl_app_5245/AssetBundle/{ver}/Release/online/ios{overseaVer}/AssetBundleInfo.json?17018086071"
        cache_file = "CacheInfo.json"
        cache_key = f"AssetBundleInfo:{ver}:{overseaVer}:etag"
        cacheData = self.server.getCacheData(".data", cache_file, False)
        CACHE_ETAG = None
        if cacheData is not None:
            cacheData = json.loads(cacheData)
            if cache_key in cacheData:
                CACHE_ETAG = cacheData[cache_key]
        else:
            cacheData = {}
        if CACHE_ETAG is not None:
            r = self.server.headContent(url)
            etag = r.headers.get("etag")
            if etag is not None and CACHE_ETAG == etag:
                print(
                    f"[PJSK][getAssetBundleInfo] using cache data: AssetBundleInfo:{ver}:{overseaVer}.json"
                )
                return json.loads(
                    self.server.getCacheData(
                        ".data", f"AssetBundleInfo_{ver}.json", False
                    )
                )
        r = self.server.getContent(url)
        msg = self.server.unpackData(r.content)
        etag = r.headers.get("etag")
        if msg:
            self.server.saveCacheData(
                ".data", "AssetBundleInfo.json", json.dumps(msg), False
            )
            self.server.saveCacheData(
                ".data", f"AssetBundleInfo_{ver}.json", json.dumps(msg), False
            )
        if etag is not None:
            cacheData[cache_key] = etag
            self.server.saveCacheData(".data", cache_file, json.dumps(cacheData), False)
            print(
                f"[PJSK][getAssetBundleInfo] saved cache file wtih cache_key = {etag}"
            )
        return msg

    def decodeSekaiEncFile(self, data: bytes):
        if data[:4] == bytes([16, 0, 0, 0]):
            newFile = b""
            offset = 4
            for i in range(16):
                for i2 in range(8):
                    if i2 < 5:
                        flag = ~data[offset] & 0xFF
                        newFile += bytes([flag])
                    else:
                        newFile += bytes([data[offset]])
                    offset += 1
            newFile += data[offset:]
            return newFile
        else:
            print("not PJSK Asset file..")
        return None


class Information(object):
    def __init__(self):
        pass

    @loggedIn
    def getInformation(self):
        url = self.domain + "/api/information"
        hr = self.server.addHeaders({})
        r = self.server.getContent(url, headers=hr)
        msg = self.server.unpackData(r.content)
        if r.status_code == 200:
            return msg
        raise Exception(msg)


class SDK(object):
    def sdkLogin(self, url, data, headers):
        res = self.server.postContent(url, data=data, headers=headers)
        return res.json()


class API(User, System, Information, SDK):
    def __init__(self):
        User.__init__(self)
        System.__init__(self)
        Information.__init__(self)
