# -*- coding: utf-8 -*-

import msgpack
import requests
import lz4.block
from Crypto.Cipher import AES
from Crypto.Util.Padding import pad, unpad
from ctypes import c_longlong as ll
from ctypes import c_ulonglong as ull
import subprocess
import os

from acb import ACBFile, name_gen_default


class Object:
    def __init__(self):
        pass

    def DecodeEncData(self, data, raw=False):
        KEY = b"\xe4\xca{\xf2 K_\xd8\x15\xbc8\xd6\x18*\x9fo4GK\xb8J\xdc\x98\x91"
        cipher = AES.new(KEY, AES.MODE_CBC, data[:16])
        d = cipher.decrypt(data[16:])
        d = unpad(d, 16)
        if raw:
            return d
        _unpack = msgpack.unpackb(d, strict_map_key=False, use_list=False, timestamp=1)
        if isinstance(_unpack, msgpack.ExtType):
            if _unpack.code == 99:
                data = _unpack.data
                msgpack_code = data[0]
                size = int.from_bytes(data[1:5], byteorder="big", signed=True)
                data = data[5:]
                data = lz4.block.decompress(data, size)
                _unpack = msgpack.unpackb(
                    data, strict_map_key=False, use_list=False, timestamp=1
                )
            else:
                raise ValueError("cant decode")
        return _unpack

    def GetRealAssetData(self, name, file_ext=".msgpack", isPlain=False):
        hash = self.getCacheServerRevisionHash(self.region)
        if hash is None or len(hash) == 0:
            hash = "9b767e3aee76ea7f2473d80efa6e048faa7ce2c5"
        if self.ResourceBaseUrl is None or len(self.ResourceBaseUrl) == 0:
            raise NotImplementedError()
        url = f"{self.ResourceBaseUrl}/{hash}/{name}{file_ext}.enc"
        if isPlain:
            url = url[:-4]
        res = requests.get(url)
        if res.status_code != 200:
            raise EOFError(f"resp not 200")
        return res.content

    @staticmethod
    def MusicEncryptLogic__GetRound(y):
        return (y & 0xF) + ((y >> 15) & 0xF) + 15

    @staticmethod
    def MusicEncryptLogic__Xorshift(x, round):
        result = ull(x).value
        if round >= 1:
            v2 = round + 1
            while v2 > 1:
                v2 -= 1
                v3 = result ^ (result << 16) ^ ((result ^ ull(result << 16).value) >> 5)
                result = ull(v3 ^ (v3 << 17)).value
        return str(hex(result))

    def dlAndDecodeMusicData(self, musicId, source, round):
        _musicId = str(musicId)
        while len(_musicId) < 7:
            _musicId = "0" + _musicId
        fileName = f"music_{_musicId}.acb"
        _m = self.GetRealAssetData(f"plain/music/music_{_musicId}.acb", "", True)
        savePath = self.saveCacheData(".cache", fileName, _m, False, "wb")

        rround = self.MusicEncryptLogic__GetRound(round)
        key = self.MusicEncryptLogic__Xorshift(source, rround)[2:]
        if len(key) > 16:
            raise ValueError(f"Key: {key} is Invlid")
        while len(key) < 16:
            key = "0" + key
        key1 = key[8:]
        key2 = key[:8]
        print(f"use Key1={key1}, Key2={key2} to decode...")
        _acb2wavs = self.getCacheData("lib", "acb2wavs.exe", False, True)
        print(_acb2wavs + f" -a {key1} -b {key2} {savePath}")
        cmd_args = [_acb2wavs, "-a", key1, "-b", key2, savePath]
        target_dir = self.getCacheData(
            ".cache", rf"_acb_music_{_musicId}.acb/internal", False, True
        )
        if not os.path.exists(target_dir):
            os.makedirs(target_dir)

        decodePath = os.path.join(target_dir, f"music_{_musicId}.wav")
        with ACBFile(savePath, hca_keys=key) as acb:
            for track in acb.track_list.tracks:
                name = name_gen_default(track)
                input_file = os.path.join(target_dir, name)
                print(name)

                with open(input_file, "wb") as out_file:
                    out_file.write(acb.get_track_data(track, unmask=True))

                if track.name[-7:] != "preview":
                    command = ["ffmpeg", "-y", "-i", input_file, decodePath]
                    subprocess.run(command, check=True)
        if os.path.exists(decodePath):
            return open(decodePath, "rb").read()
        return None
