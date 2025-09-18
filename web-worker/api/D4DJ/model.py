# -*- coding: utf-8 -*-
from time import time
from Crypto.Cipher import AES
from Crypto.Util.Padding import pad, unpad
import msgpack_lz4block
import msgpack
import lz4.block
import ssl
import certifi
import socket
import requests
import base64
import h2.connection
import h2.events
import struct
import os
from hashlib import md5
from cryptography.hazmat.primitives import padding
from cryptography.hazmat.primitives.ciphers import algorithms


class Model:
    def __init__(self):
        self.InitServiceHost = "init-d4dj.mobimon.com.tw"
        self.MainServiceHost = self.getCacheMainServiceHost(self.region)
        self.ResourceBaseUrl = self.getCacheResourceBaseUrl(self.region)
        self.ServiceClient = {}
        if self.region == "en":
            self.InitServiceHost = "pi-t3sx76pqwt.en.d4dj-world-donuts.net"
        elif self.region == "jp":
            self.InitServiceHost = "pi-gb762qno8v.d4dj-donuts.net"

    def MakeServiceReq(
        self, host, path, data, deserializeObj=None, retry=True, proxy=False
    ):
        _cl = Raw4GrpcClient(host, proxy=proxy)
        enc_data = self.EncPackData4MsgPack(data)
        headers = [("base-bin", self.EncPackData4BaseBin(self.BaseReq))]
        try:
            resp, bin = _cl.Post(path, enc_data, headers=headers)
        except ApiStatusError as err:
            if err.code == 107:
                print(f"[D4DJ][MakeServiceReq] Need Update (code: 107) on {path}")
                if self.region == "tw":
                    appName = "net.gamon.djTW"
                elif self.region == "en":
                    appName = "com.bushiroad.en.d4dj"
                elif self.region == "jp":
                    appName = "com.bushiroad.d4dj"
                else:
                    raise NotImplementedError()
                r = requests.get(f"http://php:8000/google_version?name={appName}")
                if r.status_code == 200:
                    newVer = r.json()["ver"]
                    if self.AppVersionString != newVer:
                        print(f"[D4DJ][MakeServiceReq] Get new version: {newVer}")
                        self.saveCacheAppVersionString(
                            self.region, self.AppVersionString, newVer
                        )
                        return self.InitService(self.DeviceId, newVer)
                    else:
                        raise RuntimeError(
                            f"[D4DJ][MakeServiceReq] Got same version:{appName} ({self.AppVersionString})"
                        )
                else:
                    raise RuntimeError(f"無法取得新版本: {appName}")
            elif err.code == 113:
                print("會話過期, 嘗試重登")
                self.Login(self.token, self.oneSignalId, False)
                return self.MakeServiceReq(host, path, data, deserializeObj, False)
            raise err
        except Exception as e:
            raise e
        return (
            self.DecPackData4MsgPack(resp, deserializeObj),
            self.DecPackData4BaseBin(bin),
        )

    def MakeInitServiceReq(self, path, data, deserializeObj=None):
        return self.MakeServiceReq(self.InitServiceHost, path, data, deserializeObj)

    def MakeMainServiceReq(self, path, data, deserializeObj=None):
        proxy = False
        if self.MainServiceHost is None:
            raise NotImplementedError()
        if self.region == "tw":
            proxy = True
        return self.MakeServiceReq(
            self.MainServiceHost, path, data, deserializeObj, proxy=proxy
        )

    @staticmethod
    def EncPackData4MsgPack(data):
        data = Model.MsgPack4Lz4(data)
        data = Model.EncPackData(data)
        return data

    @staticmethod
    def DecPackData4MsgPack(data, deserializeObj=None):
        data = Model.DecPackData(data)
        data = Model.decodeMsgPack(data, deserializeObj)
        return data

    @staticmethod
    def EncPackData4BaseBin(data):
        return base64.b64encode(Model.EncPackData(Model.MsgPack4Lz4(data)))

    @staticmethod
    def DecPackData4BaseBin(data):
        rdata = base64.b64decode(data)
        rdata = Model.DecPackData(rdata)
        ResponseBase = [
            "Revision",
            "NowServerTime",
            "Hash",
            "ClearedMissions",
            "ClearedAchievements",
            "Session",
            "ResetStocks",
            "ClearedCharacterMissions",
        ]
        data = Model.decodeMsgPack(rdata, ResponseBase)
        if "ClearedCharacterMissions" in data:
            # 4.5.8
            data = Model.decodeMsgPack(
                rdata,
                [
                    "Revision",
                    "NowServerTime",
                    "Hash",
                    "ClearedMissions",
                    "ClearedAchievements",
                    "ClearedCharacterMissions",
                    "Session",
                    "ResetStocks",
                ],
            )
        return data

    @staticmethod
    def EncPackData(data):
        enc_key = bytes.fromhex("7693365cc5e7f3caa33eb0aede2198c6fdf602df3b1aac77")
        iv = bytes(
            [78, 9, 72, 62, 56, 245, 255, 114, 55, 123, 158, 251, 92, 45, 51, 96]
        )
        cipher = AES.new(enc_key, AES.MODE_CBC, iv)
        data = Model.pkcs7_padding(data)
        enc = cipher.encrypt(data)
        return iv + enc

    @staticmethod
    def DecPackData(data):
        enc_key = bytes.fromhex("7693365cc5e7f3caa33eb0aede2198c6fdf602df3b1aac77")
        cipher = AES.new(enc_key, AES.MODE_CBC, data[:16])
        data = data[16:]
        if len(data) % 16 != 0:
            data = data + bytearray(len(data) % 16)
        d = cipher.decrypt(data)
        return unpad(d, 16)

    @staticmethod
    def _pad(m):
        pl = 24 - (len(m) % 24)
        return m + bytearray([pl for i in range(pl)])

    @staticmethod
    def _unpad(m):
        pl = m[-1]
        if pl > 24:
            return m
        return m[:-pl] @ staticmethod

    @staticmethod
    def pkcs7_padding(data):
        if not isinstance(data, bytes):
            data = data.encode()
        padder = padding.PKCS7(algorithms.AES.block_size).padder()
        padded_data = padder.update(data) + padder.finalize()
        return padded_data

    @staticmethod
    def pkcs7_unpadding(padded_data):
        unpadder = padding.PKCS7(algorithms.AES.block_size).unpadder()
        data = unpadder.update(padded_data)

        try:
            uppadded_data = data + unpadder.finalize()
        except ValueError:
            raise Exception("Padding is incorrect!")
        else:
            return uppadded_data

    @staticmethod
    def MsgPack4Lz4(data):
        """
        Lz4BlockArray (98)
        Lz4Block (99)
        """
        fixed_size = []
        data = msgpack.packb(data)
        size = len(data)
        if size >= 0 and size <= 255:
            fixed_size.append(0xCC)
        elif size > 255 and size <= 65535:
            fixed_size.append(0xCD)
        else:
            raise ValueError(f"未知大小轉換: {size}")
        data = lz4.block.compress(data, store_size=False)
        sb2 = size.to_bytes(length=int(size / 255) + 1, byteorder="big")
        sb = bytes(fixed_size) + sb2
        return msgpack.packb([msgpack.ExtType(98, sb), data])

    @staticmethod
    def MsgUnPack4Lz4(data):
        """
        Lz4BlockArray (98)
        Lz4Block (99)
        """
        data = msgpack.packb(data)
        size = len(size)
        data = lz4.block.compress(data, size)
        return msgpack.packb([msgpack.ExtType(98, bytes([size])), data])

    @staticmethod
    def decodeMsgPack(d, sew=None):
        buffer_size = 100 * 1024 * 1024
        deserialized = msgpack.unpackb(d)
        decompressed = b""
        if isinstance(deserialized, int):
            return deserialized
        for data in deserialized:
            if isinstance(data, bytes):
                decompressed += lz4.block.decompress(
                    data, uncompressed_size=buffer_size
                )
        data = msgpack.unpackb(
            decompressed, strict_map_key=False, use_list=False, timestamp=1
        )
        vals = sew

        def _get(_d):
            return _d[0], _d[1]

        def _read(_d, _s):
            _newdata = {}
            vals = _s
            if _d is None:
                return None
            if len(vals) == 1 and isinstance(vals[0], list):
                _v = vals[0]
                _newdata = []
                for d in _d:
                    d = _read(d, _v)
                    _newdata.append(d)
            else:
                for d in _d:
                    index = _d.index(d)
                    if index < len(vals):
                        if isinstance(vals[index], list):
                            _k, _v = _get(vals[index])
                            d = _read(d, _v)
                        else:
                            _k, _v = vals[index], None
                        _newdata[_k] = d
            return _newdata

        if sew is not None and len(sew) > 0:
            newdata = _read(data, sew)
            return newdata
        return data

    @staticmethod
    def readTo(data, sew=None):
        vals = sew

        def _get(_d):
            return _d[0], _d[1]

        def _read(_d, _s):
            _newdata = {}
            vals = _s
            if _d is None:
                return None
            if len(vals) == 1 and isinstance(vals[0], list):
                _v = vals[0]
                _newdata = []
                for d in _d:
                    d = _read(d, _v)
                    _newdata.append(d)
            else:
                index = 0
                for d in _d:
                    if index < len(vals):
                        if isinstance(vals[index], list):
                            _k, _v = _get(vals[index])
                            d = _read(d, _v)
                        else:
                            _k, _v = vals[index], None
                        _newdata[_k] = d
                    index += 1
            return _newdata

        if sew is not None and len(sew) > 0:
            newdata = _read(data, sew)
            return newdata
        return data

    @staticmethod
    def getCacheData(
        cT, cN, needHash=True, pathOnly=False, timeout=None, mode="r", timeout_resp=None
    ):
        savePath = os.path.join(os.path.dirname(os.path.realpath(__file__)), cT)
        if not os.path.exists(savePath):
            os.makedirs(savePath)
        fn = f"{cN}"
        if needHash:
            fn = md5(cN.encode()).hexdigest()
        if pathOnly:
            return savePath + f"/{fn}"
        if os.path.exists(savePath + f"/{fn}"):
            if timeout is not None:
                m_time = os.path.getmtime(savePath + f"/{fn}")
                u_time = time() - m_time
                if u_time > timeout:
                    return timeout_resp
            return open(savePath + f"/{fn}", mode).read()
        return None

    @staticmethod
    def saveCacheData(cT, cN, cD, needHash=True, mode="w"):
        savePath = os.path.join(os.path.dirname(os.path.realpath(__file__)), cT)
        if not os.path.exists(savePath):
            os.makedirs(savePath)
        fn = f"{cN}"
        if needHash:
            fn = md5(cN.encode()).hexdigest()
        data = cD
        open(savePath + f"/{fn}", mode).write(data)
        return savePath + f"/{fn}"

    @staticmethod
    def getCacheSessionByToken(token):
        session = Model.getCacheData(".session", token, timeout=60 * 60)
        if session is not None:
            session = base64.b64decode(session)
        return session

    @staticmethod
    def saveCacheSessionByToken(token, session):
        session = base64.b64encode(session).decode()
        return Model.saveCacheData(".session", token, session)

    @staticmethod
    def getCacheServerRevisionHash(region):
        session = Model.getCacheData(".data", f"ServerRevisionHash_{region}")
        return session

    @staticmethod
    def saveCacheServerRevisionHash(region, session):
        return Model.saveCacheData(".data", f"ServerRevisionHash_{region}", session)

    @staticmethod
    def getCacheAppVersionString(region, AppVersionString):
        newAppVersionString = Model.getCacheData(
            ".appVersion", f"{region}_{AppVersionString}"
        )
        if newAppVersionString is not None and newAppVersionString != AppVersionString:
            return Model.getCacheAppVersionString(region, newAppVersionString)
        return AppVersionString

    @staticmethod
    def saveCacheAppVersionString(region, AppVersionString, newAppVersionString):
        return Model.saveCacheData(
            ".appVersion", f"{region}_{AppVersionString}", newAppVersionString
        )

    @staticmethod
    def getCacheResourceBaseUrl(region):
        return Model.getCacheData(".resourceBaseUrl", f"{region}")

    @staticmethod
    def saveCacheResourceBaseUrl(region, ResourceBaseUrl):
        return Model.saveCacheData(".resourceBaseUrl", f"{region}", ResourceBaseUrl)

    @staticmethod
    def getCacheMainServiceHost(region):
        return Model.getCacheData(".mainServiceHost", f"{region}")

    @staticmethod
    def saveCacheMainServiceHost(region, ResourceBaseUrl):
        return Model.saveCacheData(".mainServiceHost", f"{region}", ResourceBaseUrl)


class Raw4GrpcClient:
    def __init__(self, host, port=443, proxy=False):
        ctx = ssl.create_default_context(cafile=certifi.where())
        ctx.set_alpn_protocols(["h2"])
        s = socket.create_connection((host, port))
        self.writer = ctx.wrap_socket(s, server_hostname=host)
        self.baseHeader = [
            ("content-type", "application/grpc"),
            (
                "user-agent",
                "grpc-csharp/1.20.0-dev grpc-c/7.0.0 (android; chttp2; godric)",
            ),
            ("grpc-accept-encoding", "identity,deflate,gzip"),
            ("accept-encoding", "identity,gzip"),
            ("te", "trailers"),
        ]
        self.h2_headers = [
            (":method", "POST"),
            (":authority", host),
            (":scheme", "https"),
        ]

        self.conn = h2.connection.H2Connection()
        self.conn.initiate_connection()
        self.writer.sendall(self.conn.data_to_send())

    def Post(self, path, data, headers=None):
        _headers = self.baseHeader.copy()
        _h2aders = self.h2_headers.copy()
        if headers is not None:
            _headers.extend(headers)
        _h2aders.append((":path", path))
        _h2aders.extend(_headers)
        self.conn.send_headers(1, _h2aders)
        _DATA = data
        dl = struct.pack("!i", len(_DATA))
        _DATA = b"\x00" + dl + data
        self.conn.send_data(stream_id=1, data=_DATA, end_stream=True)
        self.writer.sendall(self.conn.data_to_send())

        base_bin = b""
        body = b""
        grpc_status = -1
        response_stream_ended = False
        while not response_stream_ended:
            data = self.writer.recv(65536 * 1024)
            if not data:
                break
            events = self.conn.receive_data(data)
            for event in events:
                if isinstance(event, h2.events.DataReceived):
                    self.conn.acknowledge_received_data(
                        event.flow_controlled_length, event.stream_id
                    )
                    body += event.data
                elif isinstance(event, h2.events.TrailersReceived):
                    for i in event.headers:
                        if i[0] == b"grpc-status":
                            print(f"Got gRpc Status: {i[1]}")
                            grpc_status = int(i[1])
                            if grpc_status > 100:
                                raise ApiStatusError(grpc_status)
                elif isinstance(event, h2.events.ResponseReceived):
                    for i in event.headers:
                        if i[0] == b"base-bin":
                            base_bin = i[1]
                elif isinstance(event, h2.events.StreamEnded):
                    response_stream_ended = True
                    break
                elif isinstance(event, h2.events.StreamReset):
                    raise RuntimeError("Stream reset: %d" % event.error_code)
            self.writer.sendall(self.conn.data_to_send())
        self.conn.close_connection()
        self.writer.sendall(self.conn.data_to_send())
        try:
            self.writer = self.writer.unwrap()
        except:
            pass
        self.writer.close()
        if body == b"":
            raise EOFError()
        g_i = body[0]
        g_d = body[1:]
        real_data = g_d[4:]
        return real_data, base_bin


class ApiStatusError(Exception):
    def __init__(self, code):
        self.code = code

        super().__init__(f"ApiStatusCode: {self.code}")
