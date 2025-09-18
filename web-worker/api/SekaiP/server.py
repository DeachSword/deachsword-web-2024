# -*- coding: utf-8 -*-
from .config import Config
from .models import Models
import json, urllib, hashlib, time
import httpx
from base64 import b64encode
import msgpack
import umsgpack
import binascii
from Crypto.Cipher import AES
from Crypto.Util.Padding import pad, unpad

from Crypto.Hash import SHA1
from Crypto.PublicKey.RSA import RsaKey
from Crypto.PublicKey import RSA
from Crypto.Signature import pkcs1_15

import uuid
import os
from hashlib import md5, sha1


class Server(Config, Models):
    Headers = {}
    proxyDict = {"http": "http://localhost:8080", "https": "https://localhost:8080"}

    def __init__(self, cl):
        self.cl = cl
        self.Headers = {
            "User-Agent": "UnityPlayer/2019.4.19f1c1 (UnityWebRequest/1.0, libcurl/7.52.0-DEV)",
            "Content-Type": "application/octet-stream",
            "Accept": "application/octet-stream",
            "X-Unity-Version": "2019.4.19f1c1",
            "X-App-Version": "5.2.0.18641",
            "X-Data-Version": "1.13.1.4",
            "X-Asset-Version": "1.13.1",
            "X-Platform": "Android",
        }
        self.reflector = httpx.Client()
        Config.__init__(self)
        self._session = httpx.Client(http2=True)
        self.SessionId = None
        self.systemProfile = self.getCacheData("system", "systemProfile")
        self.userSettings = self.getCacheData("system", "user.auth", False)
        if self.userSettings is not None:
            self.userSettings = json.loads(self.userSettings)
        if self.systemProfile is not None:
            self.systemProfile = json.loads(self.systemProfile)
            self.Headers["X-Data-Version"] = self.systemProfile["dataVersion"]
            self.Headers["X-Asset-Version"] = self.systemProfile["assetVersion"]

    def urlEncode(self, url, path, params=[]):
        return url + path + "?" + urllib.parse.urlencode(params)

    def getJson(self, url, allowHeader=False, Headers={}):
        if allowHeader is False:
            return json.loads(self._session.get(url).text)
        else:
            res = self._session.get(url, headers=Headers)
            return json.loads(res.text)

    def setHeadersWithDict(self, headersDict):
        self.Headers.update(headersDict)

    def setHeaders(self, argument, value):
        self.Headers[argument] = value

    def addHeaders(self, source):
        headerList = {}
        headerList.update(self.Headers)
        headerList.update(source)
        return headerList

    def addPayload(self, source):
        payloadList = {}
        payloadList.update(source)
        return payloadList

    def optionsContent(self, url, data=None, headers=None):
        if headers is None:
            headers = self.Headers
        return self._session.options(url, headers=headers, data=data)

    def generate_signature(self, data: bytes, hash_function, key):
        hashed_string = hash_function.new(data)
        base_string = b64encode(hashed_string.digest())
        hashed_string = hash_function.new()
        hashed_string.update(base_string)
        signature = pkcs1_15.new(key).sign(hashed_string)
        return b64encode(signature)

    def postContent(self, url, data=None, files=None, headers=None):
        if headers is None:
            headers = self.Headers
        if self.SessionId is not None:
            headers["X-Session-Token"] = self.SessionId
        headers["X-Request-Id"] = str(uuid.uuid4())
        print(f"--> POST {url}")
        r = self._session.post(url, headers=headers, data=data, files=files)
        if "X-Session-Token" in r.headers:
            self.SessionId = r.headers["X-Session-Token"]
        return r

    def getContent(self, url, headers=None):
        if headers is None:
            headers = self.Headers
        if self.SessionId is not None:
            headers["X-Session-Token"] = self.SessionId
        print(f"--> GET {url}")
        with httpx.Client(http2=False, verify=False, timeout=30.0) as cl:
            r = cl.get(url, headers=headers)
            if "X-Session-Token" in r.headers:
                self.SessionId = r.headers["X-Session-Token"]
        print(f"<-- {r}")
        return r

    def getContentV2(self, url, headers=None):
        if headers is None:
            headers = self.Headers
        if self.SessionId is not None:
            headers["X-Session-Token"] = self.SessionId
        print(f"--> GET [V2] {url}")
        with self._session.stream("GET", url) as response:
            response.raise_for_status()
            chunks = []
            for chunk in response.iter_bytes(chunk_size=1024 * 1024):
                chunks.append(chunk)
            data = b"".join(chunks)
        if "X-Session-Token" in response.headers:
            self.SessionId = response.headers["X-Session-Token"]
        print(f"<-- [V2] {response}")
        return data

    def headContent(self, url):
        return self._session.head(url)

    def deleteContent(self, url, data=None, headers=None):
        if headers is None:
            headers = self.Headers
        if self.SessionId is not None:
            headers["X-Session-Token"] = self.SessionId
        headers["X-Request-Id"] = str(uuid.uuid4())
        r = self._session.delete(url, headers=headers, data=data)
        if "X-Session-Token" in r.headers:
            self.SessionId = r.headers["X-Session-Token"]
        return r

    def putContent(self, url, data=None, headers=None):
        if headers is None:
            headers = self.Headers
        if self.SessionId is not None:
            headers["X-Session-Token"] = self.SessionId
        headers["X-Request-Id"] = str(uuid.uuid4())
        r = self._session.put(url, headers=headers, data=data)
        if "X-Session-Token" in r.headers:
            self.SessionId = r.headers["X-Session-Token"]
        return r

    def packData(self, payload):
        data = umsgpack.packb(payload)
        KEY = b"g2fcC0ZczN9MTJ61"
        IV = b"msx3IV0i9XE5uYZ1"
        cipher = AES.new(KEY, AES.MODE_CBC, IV)
        return cipher.encrypt(pad(data, AES.block_size))

    def getCacheData(self, cT, cN, needHash=True):
        savePath = os.path.join(os.path.dirname(os.path.realpath(__file__)), cT)
        if not os.path.exists(savePath):
            os.makedirs(savePath)
        fn = f"{cN}"
        if needHash:
            fn = md5(cN.encode()).hexdigest()
        if os.path.exists(savePath + f"/{fn}"):
            return open(savePath + f"/{fn}", "r").read()
        return None

    def saveCacheData(self, cT, cN, cD, needHash=True):
        savePath = os.path.join(os.path.dirname(os.path.realpath(__file__)), cT)
        if not os.path.exists(savePath):
            os.makedirs(savePath)
        fn = f"{cN}"
        if needHash:
            fn = md5(cN.encode()).hexdigest()
        data = cD
        open(savePath + f"/{fn}", "w").write(data)
        return True

    def unpackData(self, msgpackData, act=True, raw=False):
        KEY = b"g2fcC0ZczN9MTJ61"
        IV = b"msx3IV0i9XE5uYZ1"
        cipher = AES.new(KEY, AES.MODE_CBC, IV)
        realData = cipher.decrypt(msgpackData)
        realData = unpad(realData, AES.block_size)
        msg = msgpack.unpackb(realData, use_list=True, raw=False, strict_map_key=False)
        if raw:
            return msg
        if "httpStatus" in msg:
            if msg["httpStatus"] == 426:
                raise RuntimeError("需要升級!")

        else:
            if "sessionToken" in msg:
                self.SessionId = msg["sessionToken"]
        return msg
