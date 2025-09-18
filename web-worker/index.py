# -*- coding: utf-8 -*-
import asyncio
import base64
import ctypes
import datetime
import shutil
import gc
import hashlib
import io
import json
import logging
import multiprocessing
import os
import random
import re
import subprocess
import sys
import threading
import time
import traceback
import tracemalloc
import urllib
import zlib
from logging.config import dictConfig
from pathlib import Path
import api.utils.issue_profile_image as issue_profile_image
import msgpack
import pymysql
import requests
import UnityPy
from api.D4DJ import ApiStatusError, DoroJark
from api.D4DJ.models import Chart
from api.GameRoom import GameRoom
from api.line import LastStardust
from api.SekaiP import SekaiP
from api.sLIEa import SINoALICE
from api.sLIEa_EN import SINoALICE as SINoALICE_EN
from boto3.session import Session
from botocore.exceptions import ClientError
from flask import (
    Flask,
    Response,
    redirect,
    render_template,
    request,
    stream_with_context,
)
from flask_caching import Cache
from linebot import LineBotApi
from linebot.models import *
from PIL import Image
from redis import Redis
from UnityPy.files import File

tracemalloc.start()

redis = Redis()

read_lock = threading.Lock()
write_lock = threading.Lock()
ensemble_lock = threading.Lock()
sekai_lock = multiprocessing.Semaphore(1)
s3_session = Session(env("AWS_ACCESS_KEY_ID"), env("AWS_SECRET_ACCESS_KEY"))
s3 = s3_session.client("s3", endpoint_url=env("AWS_S3_ENDPOINT_URL"))

loop = asyncio.get_event_loop()

GW_BUCKET_NAME = env("AWS_BUCKET_NAME")
GW_BUCKET_DIR = env("AWS_BUCKET_DIR_ROOT", "/")
dictConfig(
    {
        "version": 1,
        "formatters": {
            "default": {
                "format": "[%(asctime)s] %(levelname)s in %(module)s: %(message)s",
            }
        },
        "handlers": {
            "wsgi": {
                "class": "logging.StreamHandler",
                "stream": "ext://flask.logging.wsgi_errors_stream",
                "formatter": "default",
            }
        },
        "root": {"level": "INFO", "handlers": ["wsgi"]},
    }
)

sys.setrecursionlimit(5000)

project_root = os.path.dirname(__file__)
template_path = os.path.join(project_root, "page")
app = Flask(__name__, template_folder=template_path)
app.config.from_mapping(
    {
        "CACHE_TYPE": "RedisCache",
        "CACHE_KEY_PREFIX": "NDS",
        "CACHE_REDIS_URL": "redis://redis:6379",
    }
)
cache = Cache(app)

project_root = app.root_path
GR = GameRoom()


IMAGE_MAKER_COOLING = []
IMAGE_CACHE_TIMEOUT = 60 * 60 * 2  # 2小時

INORI_SEKAI = "https://www.deachsword.com/serverbot/line/inoriv2/web/sekai.aspx"
INORI_SEKAI = "http://localhost:5001/web/sekai.aspx"


@app.route("/serverbot/line/nds/")
@app.route("/serverbot/line/nds/index")
def index():
    return "Hello world!"


@app.route("/db/d4dj/images/mem/stats")
def view_memory_usage():
    snapshot = tracemalloc.take_snapshot()
    top_stats = snapshot.statistics("traceback")
    ss = "記憶體使用統計:"
    for stat in top_stats[:5]:
        ss = str(stat)
        for line in stat.traceback.format():
            ss += f"\n    {line}"
        push2Discord("MEM STATS", f"```\n{ss}\n```")
    return ss


@app.route("/s3_test")
def s3_test():
    cmd = [
        "docker",
        "run",
        "--rm",
        "-v",
        "/db/pjsk_spine:/pjsk_spine",
        "app-alice-spine-gate",
        "render-spine-official",
        "/pjsk_spine/assets/test/sekai_atlas.atlas",
        "/pjsk_spine/assets/test/v2_sd_main.json",
        "--output",
        "/pjsk_spine/out/test",
    ]
    cmd = [
        "docker",
        "exec",
        "app-alice-spine-gate-1",
        "node",
        "cli/spine-cli-v2.js",
        "render-spine-official",
        "/alice-spine-gate/.cache/sekai_atlas.atlas",
        "/alice-spine-gate/.cache/v2_sd_main.json",
        "--output",
        "/alice-spine-gate/.cache/out",
    ]
    result = subprocess.run(cmd, capture_output=True, text=True)
    if result.returncode != 0:
        return str(result.stderr)
    return str(result.stdout)


@app.route("/sekai_test")
def sekai_test():
    with open(r"./pjsk_cache_asset.bin", "rb") as f:
        check = decode_by_unity(f.read(), "db", "test_sekai")
        if check is not None:
            fp, img = check
            return "success: " + fp
    return "failed"


@app.route("/r4")
def line_r():
    return Response(
        response=json.dumps(
            {
                "key": "c3d369768f0c379c1333df4d6b8c8a67",
                "time": 1690084726,
                "expire": 154818,
                "revision": 367,
                "servers": [
                    {
                        "server_type": "legy",
                        "transport": "mobile",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "deachsword.line.naver.jp",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "legy",
                        "transport": "wifi",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "deachsword.line.naver.jp",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_obs",
                        "transport": "raw",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "obs.line-cdn.net",
                                "port": 80,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_obs",
                        "transport": "tls",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "obs.line-scdn.net",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_profile",
                        "transport": "raw",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "profile.line-cdn.net",
                                "port": 80,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_profile",
                        "transport": "tls",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "profile.line-scdn.net",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_shop",
                        "transport": "raw",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "shop.line-cdn.net",
                                "port": 80,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_shop",
                        "transport": "tls",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "shop.line-scdn.net",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_sticker",
                        "transport": "raw",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "stickershop.line-cdn.net",
                                "port": 80,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "cdn_sticker",
                        "transport": "tls",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "stickershop.line-scdn.net",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "obs",
                        "transport": "raw",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "obs.line-apps.com",
                                "port": 80,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "obs",
                        "transport": "tls",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "obs.line-apps.com",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "timeline_auth",
                        "transport": "raw",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "tauth.line.naver.jp",
                                "port": 80,
                                "priority": 1,
                            }
                        ],
                    },
                    {
                        "server_type": "timeline_auth",
                        "transport": "tls",
                        "list": [
                            {
                                "protocol": "http",
                                "host": "tauth.line.naver.jp",
                                "port": 8882,
                                "priority": 1,
                            }
                        ],
                    },
                ],
                "settings": [
                    {
                        "auto_resend": "on",
                        "auto_resend_max_retry_count": "5",
                        "auto_resend_time_limit": "3600",
                        "typing_ping_cycle": "2800",
                        "big_ping_size": "256",
                        "bg_polling": "on",
                        "bg_ping_cycle_wifi": "200000",
                        "encryption": "on",
                        "encryption_wifi": "on",
                        "prefer_tls": [
                            "obs",
                            "cdn_obs",
                            "cdn_profile",
                            "cdn_shop",
                            "cdn_sticker",
                        ],
                    }
                ],
                "payload": {
                    "settings": {"ping_cycle": "30", "bg_ping_cycle": "420"},
                    "servers": {
                        "legy": {
                            "mobile": [
                                {
                                    "protocol": "http2",
                                    "host": "gwz.line.naver.jp",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                },
                                {
                                    "protocol": "spdy",
                                    "host": "gwz.line.naver.jp",
                                    "port": 8882,
                                    "priority": 2,
                                    "secure": "tls",
                                },
                                {
                                    "protocol": "spdy",
                                    "host": "gwz.line.naver.jp",
                                    "port": 8882,
                                    "priority": 3,
                                    "secure": "enc",
                                },
                            ],
                            "wifi": [
                                {
                                    "protocol": "http2",
                                    "host": "gwz.line.naver.jp",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                },
                                {
                                    "protocol": "spdy",
                                    "host": "gwz.line.naver.jp",
                                    "port": 8882,
                                    "priority": 2,
                                    "secure": "tls",
                                },
                                {
                                    "protocol": "spdy",
                                    "host": "gwx.line.naver.jp",
                                    "port": 8882,
                                    "priority": 3,
                                    "secure": "enc",
                                },
                            ],
                        },
                        "cdn_obs": {
                            "mobile": [
                                {
                                    "protocol": "http",
                                    "host": "obs.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                            "wifi": [
                                {
                                    "protocol": "http",
                                    "host": "obs.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                        },
                        "cdn_sticker": {
                            "mobile": [
                                {
                                    "protocol": "http",
                                    "host": "stickershop.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                            "wifi": [
                                {
                                    "protocol": "http",
                                    "host": "stickershop.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                        },
                        "cdn_profile": {
                            "mobile": [
                                {
                                    "protocol": "http",
                                    "host": "profile.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                            "wifi": [
                                {
                                    "protocol": "http",
                                    "host": "profile.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                        },
                        "cdn_shop": {
                            "mobile": [
                                {
                                    "protocol": "http",
                                    "host": "shop.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                            "wifi": [
                                {
                                    "protocol": "http",
                                    "host": "shop.line-scdn.net",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                        },
                        "obs": {
                            "mobile": [
                                {
                                    "protocol": "http",
                                    "host": "obs.line-apps.com",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                            "wifi": [
                                {
                                    "protocol": "http",
                                    "host": "obs.line-apps.com",
                                    "port": 8882,
                                    "priority": 1,
                                    "secure": "tls",
                                }
                            ],
                        },
                    },
                },
            }
        ),
        status=200,
        mimetype="application/json",
    )


@app.route("/sys")
@app.route("/sys/<req>/<req2>", methods=["GET", "POST"])
def maimai_PowerOn(req=None, req2=None):
    resp = {"type": "rave", "data": req}
    data_raw = request.stream.read()
    data = zlib.decompress(base64.b64decode(data_raw))
    res = requests.post(f"http://127.0.0.1:22333/sys/{req}/{req2}", data=data_raw)
    push2Discord("maimai", f"req: {req}, {req2}\nerror: {data}\nres: {res.content}")
    return Response(response=res.content)


@app.route("/tools/messagepack", methods=["GET"])
def tools_msgpack():
    reply = "Content-Type: text/html\n\nHello Python World!"
    return render_template("messagepack.php")


@app.route("/serverbot/line/nds/chen", methods=["GET"])
def chen():
    url = request.args.get("url")
    res = requests.get(url)
    return Response(
        response=res.content,
        mimetype="image/png",
        status=res.status_code,
        headers={"Content-disposition": "attachment;"},
    )


@app.route("/serverbot/line/nds/stream", methods=["POST", "GET"])
def streamed_response():
    def generate():
        yield "Hello "
        yield "world "
        yield "!"

    return app.response_class(stream_with_context(generate()))


@app.route("/serverbot/line/nds/gf/<act>")
@app.route("/serverbot/line/nds/gf/<act>/<data>")
@app.route("/serverbot/line/nds/gf/<act>/<data>/best<type>/<id>")
def GFDB(act=None, data=None, type=None, id=None):
    conn = pymysql.connect(
        host=env("GW_DATABASE_HOST"),
        user=env("GW_DATABASE_USERNAME"),
        passwd=env("GW_DATABASE_PWD"),
        db=env("GW_DATABASE_DSGW"),
    )
    cursor = conn.cursor(pymysql.cursors.DictCursor)
    setting_file_path = os.path.join(project_root, "./api/gf/setting.json")
    setting = json.loads(open(setting_file_path).read())
    if act == "sign":
        return setting["sign"]
    elif act == "db":
        res_data = {}
        if data == "gf_developlog":
            res_data = file_get_contents(
                os.path.join(project_root, "./db/gf/gf_developlog.json")
            )
        elif data == "eq_developlog":
            res_data = file_get_contents(
                os.path.join(project_root, "./db/gf/eq_developlog.json")
            )
        if res_data:
            if id != None and type != None:
                type += "_id"
                res_data2 = {}
                res_data3 = []
                for db in json.loads(res_data):
                    if str(db.get(type, -1)) == id:
                        ckey = "%s&%s&%s&%s&%s" % (
                            db["mp"],
                            db["ammo"],
                            db["mre"],
                            db["part"],
                            db["core"],
                        )
                        if ckey in res_data2:
                            res_data2[ckey]["c"] += 1
                        else:
                            res_data2[ckey] = {}
                            res_data2[ckey]["c"] = 1
                            res_data2[ckey]["v"] = db
                res_data3 = [
                    v["v"]
                    for k, v in sorted(
                        res_data2.items(), key=lambda k: k[1]["c"], reverse=True
                    )
                ]
                res_data = json.dumps(res_data3)
            return Response(response=res_data, mimetype="application/json")
    elif act == "test1":
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "http://p.txwy.tw/api2/guest", headers=headers, data=env("GF_API_AUTH_DATA")
        )
        if res.json():
            try:
                sid = res.json()["sid"]
                res = requests.post(
                    "https://sn-game.txwy.tw/index.php/1001/Index/getUidTianxiaQueue",
                    headers=headers,
                    data=env("GF_API_REQ_BASE_DATA") + "&sid=" + sid,
                )
                if res.text[:9] == "error:102":
                    res = requests.post(
                        "https://sn-game.txwy.tw/index.php/1001/Index/getUidTianxiaQueue",
                        headers=headers,
                        data=env("GF_API_REQ_BASE_DATA") + "&sid=" + sid,
                    )
                return "data2(" + sid + "): " + res.text
            except:
                return res.text
        return "data1: " + res.text
    elif act == "test2":
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "http://gf.ucenter.ppgame.com/devid_login",
            headers=headers,
            data=env("GF_API_DEVID_LOGIN_DATA"),
        )
        return res.text
    elif act == "test3":
        # JP
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "http://gfjp-game.sunborngame.com/index.php/1001/Index/getUidEnMicaQueue",
            headers=headers,
            data=env("GF_JP_API_REQ_BASE_DATA"),
        )
        return res.text
    elif act == "testcn":
        sign = setting.get("sign_cn")
        outdatacode = AuthCode('{"dev_type":0}', sign)
        params = {
            "uid": setting.get("uid_cn"),
            "outdatacode": outdatacode,
            "req_id": int(time.time()) * 100000 + 18,
        }
        req = urllib.parse.urlencode(params)
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "http://gf-adrgw-cn-zs-game-0001.ppgame.com/index.php/1000/Gun/developLog",
            headers=headers,
            data=req,
        )
        try:
            return (
                str(AuthCode(res.text, sign, type="decode"))
                + "<br>"
                + str(res.text)
                + "<br>tttt"
            )
        except:
            return res.text
    elif act == "testjp":
        sign = setting.get("sign_jp")
        outdatacode = AuthCode('{"dev_type":0}', sign)
        params = {
            "uid": setting["uid_jp"],
            "outdatacode": outdatacode,
            "req_id": int(time.time()) * 100000 + 18,
        }
        req = urllib.parse.urlencode(params)
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "http://gfjp-game.sunborngame.com/index.php/1001/Gun/developLog",
            headers=headers,
            data=req,
        )
        try:
            return (
                str(AuthCode(res.text, sign, type="decode"))
                + "<br>"
                + str(res.text)
                + "<br>tttt"
            )
        except:
            return res.text
    elif act == "testen":
        sign = setting.get("sign_en")
        outdatacode = AuthCode('{"dev_type":0}', sign)
        params = {
            "uid": setting.get("uid_en"),
            "outdatacode": outdatacode,
            "req_id": int(time.time()) * 100000 + 18,
        }
        req = urllib.parse.urlencode(params)
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "http://gf-game.sunborngame.com/index.php/1001/Gun/developLog",
            headers=headers,
            data=req,
        )
        try:
            return (
                str(AuthCode(res.text, sign, type="decode"))
                + "<br>"
                + str(res.text)
                + "<br>tttt"
            )
        except:
            return res.text
    elif act == "testtw":
        sign = setting.get("sign")
        outdatacode = AuthCode('{"dev_type":0}', sign)
        params = {
            "uid": setting.get("uid_tw"),
            "outdatacode": outdatacode,
            "req_id": int(time.time()) * 100000 + 18,
        }
        req = urllib.parse.urlencode(params)
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "https://sn-game.txwy.tw/index.php/1001/Gun/developLog",
            headers=headers,
            data=req,
        )
        try:
            return (
                str(AuthCode(res.text, sign, type="decode"))
                + "<br>"
                + str(res.text)
                + "<br>tttt"
            )
        except:
            return res.text
    elif act == "developlog_eq":
        sign = setting["sign"]
        outdatacode = AuthCode('{"dev_type":1}', sign)
        params = {
            "uid": setting["uid_tw"],
            "outdatacode": outdatacode,
            "req_id": int(time.time()) * 100000 + 18,
        }
        req = urllib.parse.urlencode(params)
        headers = {
            "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
            "Content-Type": "application/x-www-form-urlencoded",
        }
        res = requests.post(
            "https://sn-game.txwy.tw/index.php/1001/Equip/developLog",
            headers=headers,
            data=req,
        )
        return AuthCode(res.text, sign, type="decode")
    elif act == "developlog":
        updateTime = setting.get("updateTime")
        if time.time() - updateTime > 300:
            setting["updateTime"] = time.time()
            file_put_contents(
                os.path.join(project_root, "./api/gf/setting.json"), json.dumps(setting)
            )
            url = "https://sn-game.txwy.tw/index.php/1000/Gun/developLog"
            sign = setting.get("sign")
            sign_jp = setting.get("sign_jp")
            sign_cn = setting.get("sign_cn")
            sign_en = setting.get("sign_en")
            uid_en = setting.get("uid_en")
            # 台
            outdatacode = AuthCode('{"dev_type":0}', sign)
            outdatacode1 = AuthCode('{"dev_type":1}', sign)
            outdatacode2 = AuthCode('{"dev_type":2}', sign)
            # 日
            outdatacode10 = AuthCode('{"dev_type":0}', sign_jp)
            outdatacode11 = AuthCode('{"dev_type":1}', sign_jp)
            outdatacode12 = AuthCode('{"dev_type":2}', sign_jp)
            # 陸
            outdatacode20 = AuthCode('{"dev_type":0}', sign_cn)
            outdatacode21 = AuthCode('{"dev_type":1}', sign_cn)
            outdatacode22 = AuthCode('{"dev_type":2}', sign_cn)
            # 美
            outdatacode30 = AuthCode('{"dev_type":0}', sign_en)
            outdatacode31 = AuthCode('{"dev_type":1}', sign_en)
            outdatacode32 = AuthCode('{"dev_type":2}', sign_en)

            params = {
                "uid": setting.get("uid_tw"),
                "outdatacode": outdatacode,
                "req_id": int(time.time()) * 100000 + 18,
            }
            req = urllib.parse.urlencode(params)
            req1 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_tw"),
                    "outdatacode": outdatacode1,
                    "req_id": int(time.time()) * 100000 + 19,
                }
            )
            req2 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_tw"),
                    "outdatacode": outdatacode2,
                    "req_id": int(time.time()) * 100000 + 20,
                }
            )

            req10 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_jp"),
                    "outdatacode": outdatacode10,
                    "req_id": int(time.time()) * 100000 + 18,
                }
            )
            req11 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_jp"),
                    "outdatacode": outdatacode11,
                    "req_id": int(time.time()) * 100000 + 19,
                }
            )
            req12 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_jp"),
                    "outdatacode": outdatacode12,
                    "req_id": int(time.time()) * 100000 + 20,
                }
            )

            req20 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_cn"),
                    "outdatacode": outdatacode20,
                    "req_id": int(time.time()) * 100000 + 18,
                }
            )
            req21 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_cn"),
                    "outdatacode": outdatacode21,
                    "req_id": int(time.time()) * 100000 + 19,
                }
            )
            req22 = urllib.parse.urlencode(
                {
                    "uid": setting.get("uid_cn"),
                    "outdatacode": outdatacode22,
                    "req_id": int(time.time()) * 100000 + 20,
                }
            )

            req30 = urllib.parse.urlencode(
                {
                    "uid": uid_en,
                    "outdatacode": outdatacode30,
                    "req_id": int(time.time()) * 100000 + 18,
                }
            )
            req31 = urllib.parse.urlencode(
                {
                    "uid": uid_en,
                    "outdatacode": outdatacode31,
                    "req_id": int(time.time()) * 100000 + 19,
                }
            )
            req32 = urllib.parse.urlencode(
                {
                    "uid": uid_en,
                    "outdatacode": outdatacode32,
                    "req_id": int(time.time()) * 100000 + 20,
                }
            )

            headers = {
                "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
                "Content-Type": "application/x-www-form-urlencoded",
            }
            res = requests.post(
                "https://sn-game.txwy.tw/index.php/1001/Gun/developLog",
                headers=headers,
                data=req,
            )
            res1 = requests.post(
                "https://sn-game.txwy.tw/index.php/1001/Equip/developLog",
                headers=headers,
                data=req1,
            )
            res2 = requests.post(
                "https://sn-game.txwy.tw/index.php/1001/Gun/developLog",
                headers=headers,
                data=req2,
            )

            res10 = requests.post(
                "http://gfjp-game.sunborngame.com/index.php/1001/Gun/developLog",
                headers=headers,
                data=req10,
            )
            res11 = requests.post(
                "http://gfjp-game.sunborngame.com/index.php/1001/Equip/developLog",
                headers=headers,
                data=req11,
            )
            res12 = requests.post(
                "http://gfjp-game.sunborngame.com/index.php/1001/Gun/developLog",
                headers=headers,
                data=req12,
            )

            res20 = requests.post(
                "http://gf-adrgw-cn-zs-game-0001.ppgame.com/index.php/1000/Gun/developLog",
                headers=headers,
                data=req20,
            )
            res21 = requests.post(
                "http://gf-adrgw-cn-zs-game-0001.ppgame.com/index.php/1000/Equip/developLog",
                headers=headers,
                data=req21,
            )
            res22 = requests.post(
                "http://gf-adrgw-cn-zs-game-0001.ppgame.com/index.php/1000/Gun/developLog",
                headers=headers,
                data=req22,
            )

            res30 = requests.post(
                "http://gf-game.sunborngame.com/index.php/1001/Gun/developLog",
                headers=headers,
                data=req30,
            )
            res31 = requests.post(
                "http://gf-game.sunborngame.com/index.php/1001/Equip/developLog",
                headers=headers,
                data=req31,
            )
            res32 = requests.post(
                "http://gf-game.sunborngame.com/index.php/1001/Gun/developLog",
                headers=headers,
                data=req32,
            )
            gf_developlog = eq_developlog = {"TW": 0, "JP": 0, "CN": 0, "EN": 0}

            VERS = ["TW", "CN", "JP", "EN"]

            for ver in VERS:
                cursor.execute(
                    "select max(id) as id FROM gf_developlog where ver='%s'" % ver
                )
                maxid = cursor.fetchone()["id"]
                if maxid == None:
                    maxid = 0
                gf_developlog[ver] = int(maxid)
                cursor.execute(
                    "select max(id) as id FROM eq_developlog where ver='%s'" % ver
                )
                maxid = cursor.fetchone()["id"]
                if maxid == None:
                    maxid = 0
                eq_developlog[ver] = int(maxid)
            file_put_contents(
                os.path.join(project_root, "./api/gf_developlog"),
                json.dumps(gf_developlog),
            )
            file_put_contents(
                os.path.join(project_root, "./api/eq_developlog"),
                json.dumps(eq_developlog),
            )

            isNotLogin_tw = False
            if res.status_code == 200:
                if res.text[0] == "#":
                    data2 = json.loads(AuthCode(res.text, sign, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if int(_data["id"]) > gf_developlog["TW"]:
                            cursor.execute(
                                "INSERT INTO gf_developlog (id, dev_type, gun_id, mp, ammo, mre, part, core, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,'TW')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["gun_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["core"],
                                )
                            )
                elif res.text == "error:1" or res.text == "error:0":
                    isNotLogin_tw = True
            if res1.status_code == 200:
                if res1.text[0] == "#":
                    data2 = json.loads(AuthCode(res1.text, sign, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if int(_data["id"]) > eq_developlog["TW"]:
                            cursor.execute(
                                "INSERT INTO eq_developlog (id, dev_type, equip_id, mp, ammo, mre, part, input_level, core, fairy_id, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,'TW')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["equip_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["input_level"],
                                    _data["core"],
                                    _data["fairy_id"],
                                )
                            )
                elif res1.text == "error:1" or res1.text == "error:0":
                    isNotLogin_tw = True
            if res2.status_code == 200:
                if res2.text[0] == "#":
                    data2 = json.loads(AuthCode(res2.text, sign, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if int(_data["id"]) > gf_developlog["TW"]:
                            cursor.execute(
                                "INSERT INTO gf_developlog (id, dev_type, gun_id, mp, ammo, mre, part, core, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,'TW')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["gun_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["core"],
                                )
                            )
                elif res2.text == "error:1" or res2.text == "error:0":
                    isNotLogin_tw = True

            # 日
            isNotLogin_jp = False
            if res10.status_code == 200:
                if res10.text[0] == "#":
                    data2 = json.loads(AuthCode(res10.text, sign_jp, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if int(_data["id"]) > gf_developlog["JP"]:
                            cursor.execute(
                                "INSERT INTO gf_developlog (id, dev_type, gun_id, mp, ammo, mre, part, core, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,'JP')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["gun_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["core"],
                                )
                            )
                elif res1.text == "error:1" or res1.text == "error:0":
                    isNotLogin_jp = True
            if res11.status_code == 200:
                if res11.text[0] == "#":
                    data2 = json.loads(AuthCode(res11.text, sign_jp, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if "equip_id" not in _data:
                            file_put_contents(
                                os.path.join(project_root, "./api/testData"),
                                json.dumps(_data),
                            )
                        if int(_data["id"]) > eq_developlog["JP"]:
                            cursor.execute(
                                "INSERT INTO eq_developlog (id, dev_type, equip_id, mp, ammo, mre, part, input_level, core, fairy_id, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,'JP')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["equip_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["input_level"],
                                    _data["core"],
                                    _data["fairy_id"],
                                )
                            )
                elif res1.text == "error:1" or res1.text == "error:0":
                    isNotLogin_jp = True
            if res12.status_code == 200:
                if res12.text[0] == "#":
                    data2 = json.loads(AuthCode(res12.text, sign_jp, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if int(_data["id"]) > gf_developlog["JP"]:
                            cursor.execute(
                                "INSERT INTO gf_developlog (id, dev_type, gun_id, mp, ammo, mre, part, core, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,'JP')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["gun_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["core"],
                                )
                            )
                elif res1.text == "error:1" or res1.text == "error:0":
                    isNotLogin_jp = True

            # 陸
            isNotLogin_cn = False
            if res20.status_code == 200:
                if res20.text[0] == "#":
                    data2 = json.loads(AuthCode(res20.text, sign_cn, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if int(_data["id"]) > gf_developlog["CN"]:
                            cursor.execute(
                                "INSERT INTO gf_developlog (id, dev_type, gun_id, mp, ammo, mre, part, core, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,'CN')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["gun_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["core"],
                                )
                            )
                elif res20.text == "error:1" or res20.text == "error:0":
                    isNotLogin_cn = True
            if res21.status_code == 200:
                if res21.text[0] == "#":
                    data2 = json.loads(AuthCode(res21.text, sign_cn, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if "equip_id" not in _data:
                            file_put_contents(
                                os.path.join(project_root, "./api/testData"),
                                json.dumps(_data),
                            )
                        if int(_data["id"]) > eq_developlog["CN"]:
                            cursor.execute(
                                "INSERT INTO eq_developlog (id, dev_type, equip_id, mp, ammo, mre, part, input_level, core, fairy_id, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,'CN')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["equip_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["input_level"],
                                    _data["core"],
                                    _data["fairy_id"],
                                )
                            )
                elif res21.text == "error:1" or res21.text == "error:0":
                    isNotLogin_cn = True
            if res22.status_code == 200:
                if res22.text[0] == "#":
                    data2 = json.loads(AuthCode(res22.text, sign_cn, type="decode"))[
                        "log_list"
                    ]
                    for _data in data2:
                        if int(_data["id"]) > gf_developlog["CN"]:
                            cursor.execute(
                                "INSERT INTO gf_developlog (id, dev_type, gun_id, mp, ammo, mre, part, core, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,'CN')"
                                % (
                                    _data["id"],
                                    _data["dev_type"],
                                    _data["gun_id"],
                                    _data["mp"],
                                    _data["ammo"],
                                    _data["mre"],
                                    _data["part"],
                                    _data["core"],
                                )
                            )
                elif res22.text == "error:1" or res22.text == "error:0":
                    isNotLogin_cn = True
                else:
                    file_put_contents(
                        os.path.join(project_root, "./api/testData"), res22.text
                    )

            # 美
            debug_gfen = []
            isNotLogin_en = False
            for res in [res30, res31, res32]:
                if res.status_code == 200:
                    _res = res.text
                    if _res[0] == "#":
                        data2 = json.loads(AuthCode(_res, sign_en, type="decode"))[
                            "log_list"
                        ]
                        for _data in data2:
                            if "gun_id" in _data:
                                if int(_data["id"]) > gf_developlog["EN"]:
                                    cursor.execute(
                                        "INSERT INTO gf_developlog (id, dev_type, gun_id, mp, ammo, mre, part, core, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,'EN')"
                                        % (
                                            _data["id"],
                                            _data["dev_type"],
                                            _data["gun_id"],
                                            _data["mp"],
                                            _data["ammo"],
                                            _data["mre"],
                                            _data["part"],
                                            _data["core"],
                                        )
                                    )
                                    debug_gfen.append(_data)
                            else:
                                if int(_data["id"]) > eq_developlog["EN"]:
                                    cursor.execute(
                                        "INSERT INTO eq_developlog (id, dev_type, equip_id, mp, ammo, mre, part, input_level, core, fairy_id, ver) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,'EN')"
                                        % (
                                            _data["id"],
                                            _data["dev_type"],
                                            _data["equip_id"],
                                            _data["mp"],
                                            _data["ammo"],
                                            _data["mre"],
                                            _data["part"],
                                            _data["input_level"],
                                            _data["core"],
                                            _data["fairy_id"],
                                        )
                                    )
                    elif _res == "error:102-2#1":
                        pass
                    elif _res == "error:1" or _res == "error:0":
                        isNotLogin_en = True
            file_put_contents(
                os.path.join(project_root, "./api/gf/debug_gfen.json"),
                json.dumps(debug_gfen),
            )

            conn.commit()

            savedata = []
            for ver in VERS:
                cursor.execute(
                    "select dev_type, gun_id, mp, ammo, mre, part, core, ver from gf_developlog WHERE ver='%s' order by createTime desc limit 50000"
                    % ver
                )
                savedata += cursor.fetchall()
            file_put_contents(
                os.path.join(project_root, "./db/gf/gf_developlog.json"),
                json.dumps(savedata),
            )
            savedata = []
            for ver in VERS:
                cursor.execute(
                    "select dev_type, equip_id, mp, ammo, mre, part, input_level, core, fairy_id, ver from eq_developlog WHERE ver='%s' order by createTime desc limit 50000"
                    % ver
                )
                savedata += cursor.fetchall()
            file_put_contents(
                os.path.join(project_root, "./db/gf/eq_developlog.json"),
                json.dumps(savedata),
            )
        if data == "getall":
            cursor.execute("select DISTINCT gun_id from gf_developlog ORDER BY gun_id")
            _data = []
            for i in cursor.fetchall():
                if i["gun_id"] not in _data:
                    _data.append(i["gun_id"])
            return Response(response=json.dumps(_data), mimetype="application/json")
        elif data == "raw":
            outdatacode = AuthCode('{"dev_type":2}', sign)
            params = {
                "uid": env("GF_API_TEST_USER_ID"),
                "outdatacode": outdatacode,
                "req_id": int(time.time()) * 100000 + 18,
            }
            req = urllib.parse.urlencode(params)
            headers = {
                "User-Agent": "Dalvik/2.1.0 (Linux; U; Android 5.1.1; LGM-V300K Build/N2G47H)",
                "Content-Type": "application/x-www-form-urlencoded",
            }
            res = requests.post(
                "https://sn-game.txwy.tw/index.php/1001/Gun/developLog",
                headers=headers,
                data=req,
            )
            return Response(
                response=AuthCode(res.text, sign, type="decode"),
                mimetype="application/json",
            )
        elif data != None:
            _data = []
            if (
                cursor.execute(
                    "select dev_type, mp, ammo, mre, part, core from gf_developlog where gun_id='%s'"
                    % data
                )
                > 0
            ):
                _data = cursor.fetchall()
            return Response(response=json.dumps(_data), mimetype="application/json")
    return "OK"


@app.route(
    "/db/sinoalice/<region>/images/ab/<imageType>/<imageId>.png",
    defaults={"exData": None},
)
@app.route("/db/sinoalice/<region>/images/ab/<imageType>/<imageId>/<exData>.png")
@cache.memoize(timeout=IMAGE_CACHE_TIMEOUT)
def SOA_EN_IMG(region, imageType=None, imageId=None, exData=None):
    filepath = None
    filepath2 = None
    SPINE_EXT = False
    ckey = None
    if imageType == "_":
        filepath = "./db/alice/_/Sprite/%s.png" % (imageId)
    elif imageType == "bossstory":
        filepath = (
            "./db/alice_" + region + "/Android/bossstory/%s/%s" % (imageId, exData)
        )
        ckey = "bossstory/%s" % imageId
    elif imageType == "background":
        filepath = (
            "./db/alice_"
            + region
            + "/Android/background/%s/%s" % (imageId, exData.split(".")[0])
        )
        ckey = "background/%s" % imageId
    elif imageType == "art":
        filepath = "./db/alice_" + region + "/Android/%s/%s" % (imageId, exData)
        ckey = imageId
    elif imageType == "character":
        filepath = (
            "./db/alice_"
            + region
            + "/Android/character/%s/CharacterIcon%s" % (imageId, exData)
        )
        ckey = "character/" + imageId
    elif imageType == "character_s":
        imageType = "character"
        filepath = (
            "./db/alice_"
            + region
            + "/Android/character/%s/CharacterS%s" % (imageId, exData)
        )
        ckey = "character/" + imageId
    elif imageType == "enemy":
        filepath = (
            "./db/alice_" + region + "/Android/enemy/%s/EnemyS%s" % (imageId, exData)
        )
        ckey = "enemy/" + imageId
    elif imageType[:4] == "card":
        filepath = (
            "./db/alice_" + region + "/Android/card/%s/CardS%s" % (imageId, exData)
        )
        ckey = "card/" + imageId
    elif imageType == "questcharacter":
        filepath = (
            "./db/alice_"
            + region
            + "/Android/questcharacter/%s/%sImage" % (imageId, exData)
        )
        ckey = "questcharacter/" + imageId
    elif imageType == "cardl":
        filepath = (
            "./db/alice_"
            + region
            + "/Android/cardl/card/%s/%s/CardL%s" % (imageId, exData, exData)
        )
        ckey = "cardl/card/%s/%s" % (imageId, exData)
    elif imageType == "cardcrystal":
        filepath = (
            "./db/alice_"
            + region
            + "/Android/cardcrystal/card/%s/%s/CardCrystal%s"
            % (imageId, exData, exData)
        )
        ckey = "cardcrystal/card/%s/%s" % (imageId, exData)
    elif imageType[:6] == "banner" or imageType[:6] == "bannre":
        filepath = (
            "./db/alice_"
            + region
            + "/Android/fxm_banners/en/%s/BannerS%s" % (imageId, exData)
        )
        filepath2 = (
            "./db/alice_"
            + region
            + "/Android/fxm_banners/en/%s/BannerS%s" % (imageId, exData)
        )
        if region == "jp":
            filepath = (
                "./db/alice_" + region + "/Android/%s/BannerS%s" % (imageType, exData)
            )
        ckey = imageId
        if imageType != "banner":
            filepath = (
                "./db/alice_"
                + region
                + "/Android/fxm_banners/en/%s/BannerS%s" % (imageType, imageId)
            )
            if region == "jp":
                filepath = (
                    "./db/alice_"
                    + region
                    + "/Android/%s/BannerS%s" % (imageType, imageId)
                )
                filepath2 = (
                    "./db/alice_"
                    + region
                    + "/Android/%s/BannerL%s" % (imageType, imageId)
                )
            if imageId[:4] == "test":
                filepath = (
                    "./db/alice_" + region + "/Android/%s/%s" % (imageType, imageId)
                )
                filepath2 = (
                    "./db/alice_" + region + "/Android/%s/%s" % (imageType, imageId)
                )
            ckey = imageType
    elif imageType[:4] == "item":
        filepath = "./db/alice_" + region + "/Android/%s/Item%s" % (imageId, exData)
        ckey = imageId
        if imageType != "item":
            filepath = (
                "./db/alice_" + region + "/Android/%s/Item%s" % (imageType, imageId)
            )
            ckey = imageType
    elif imageType[:10] == "wallbanner":
        ckey = "%s/%s" % (imageType, imageId)
        filepath = "./db/alice_" + region + "/Android/%s/WallBanner%s" % (ckey, exData)
    elif imageType == "csl2d_l":
        imageType = "character_spine_l_prefab"  # fixed
        SPINE_EXT = True
        filepath = f"./db/alice_spine/{imageId}.png"
        exData = "spine"
        ckey = "spine"
    else:
        _imageType = ""
        _imageType2 = ""
        _imageType2Break = False
        for _it in imageType:
            if _it == "_":
                _imageType2Break = True
            try:
                int(_it)
            except:
                if _imageType == "":
                    _it = _it.upper()
                _imageType += _it
                if not _imageType2Break:
                    _imageType2 += _it
        _imageId = _imageType2 + imageId
        filepath = (
            "./db/alice_" + region + "/Android/%s/%s" % (_imageType.lower(), _imageId)
        )
        ckey = imageType
        if exData != "":
            filepath += "/%s" % exData
            ckey += "/%s" % imageId
    filePath_webp = None
    filePath2 = None
    filePath2_webp = None
    if filepath[-4:] == ".png":
        filePath_webp = os.path.join(project_root, filepath[:-4] + ".webp")
    elif "." not in filepath[1:]:
        filePath_webp = os.path.join(project_root, filepath + ".webp")
    filePath = os.path.join(project_root, filepath)
    if filepath2 is not None:
        folder_path2, file_name2 = os.path.split(filepath2)
        base_name2, file_extension2 = os.path.splitext(file_name2)
        filePath2 = os.path.join(project_root, filepath2)
        if file_extension2 == "":
            filePath2_webp = os.path.join(project_root, filepath2 + ".webp")
        else:
            filePath2_webp = os.path.join(
                project_root, folder_path2, base_name2 + ".webp"
            )
    logging.info(f"filePath: {filePath}, filePath_webp: {filePath_webp}")
    if filePath_webp is not None and is_file_exists(filePath_webp):
        reply = file_get_contents(filePath_webp, "rb")
        return Response(
            response=reply,
            mimetype="image/webp",
            headers={"cache-control": "max-age=31536000"},
        )
    elif is_file_exists(filePath):
        reply = file_get_contents(filePath, "rb")

        with io.BytesIO(reply) as byte_stream:
            im = Image.open(byte_stream)
            with io.BytesIO() as output_stream:
                im.save(output_stream, "webp")
                output_stream.seek(0)
                file_put_contents(filePath_webp, output_stream.getvalue())
                remove_file(filePath)
        reply = file_get_contents(filePath_webp, "rb")
        return Response(
            response=reply,
            mimetype="image/webp",
            headers={"cache-control": "max-age=31536000"},
        )
    elif filePath2_webp is not None and is_file_exists(filePath2_webp):
        reply = file_get_contents(filePath2_webp, "rb")
        return Response(
            response=reply,
            mimetype="image/webp",
            headers={"cache-control": "max-age=31536000"},
        )
    elif filepath2 is not None and is_file_exists(filePath2):
        reply = file_get_contents(filepath2, "rb")
        with io.BytesIO(reply) as byte_stream:
            im = Image.open(byte_stream)
            with io.BytesIO() as output_stream:
                im.save(output_stream, "webp")
                output_stream.seek(0)
                file_put_contents(filePath2_webp, output_stream.getvalue())
                remove_file(filepath2)
                reply = file_get_contents(filePath2_webp, "rb")
        return Response(
            response=reply,
            mimetype="image/png",
            headers={"cache-control": "max-age=31536000"},
        )
    elif ckey is not None:
        dtext = "%s/%s" % (imageType, imageId)
        if exData == None:
            dtext = imageType
        domain = "https://webcontents-sinoalice-g.pokelabo.jp"
        if region == "jp":
            domain = "https://webcontents-sinoalice.pokelabo.jp"
        durl = domain + "/assetbundle/Android/%s" % dtext
        if "banner" in imageType and region == "en":
            durl = domain + "/assetbundle/Android/fxm_banners/en/%s" % dtext
        INORI_URL = "https://www.deachsword.com/serverbot/line/inoriv2/web/soabg.aspx"
        INORI_URL = "http://localhost:5001/web/soabg.aspx"
        INORI_ARGS = {"v": region, "d": durl}
        if SPINE_EXT:
            INORI_ARGS["ext"] = "soa_spine"
            INORI_ARGS["spine_name"] = f"{imageType}_{imageId}"
            if INORI_ARGS["spine_name"] in IMAGE_MAKER_COOLING:
                return Response(response="伺服器繁忙...", status=503)
            IMAGE_MAKER_COOLING.append(INORI_ARGS["spine_name"])
        baseUri = INORI_URL + f"?{urllib.parse.urlencode(INORI_ARGS)}"
        res = requests.get(baseUri)
        if res.status_code == 200:
            try:
                if SPINE_EXT:
                    try:
                        SPINE_MAKER_PATH = os.path.join(
                            project_root, "db/alice_spine/make2D_v2.py"
                        )
                        SPINE_CACHE_PATH = os.path.join(
                            project_root, f"db/alice_spine/cache/{imageType}_{imageId}"
                        )
                        SP_EXT_ARGS = [
                            "python",
                            SPINE_MAKER_PATH,
                            os.path.join(SPINE_CACHE_PATH, "SpineBin.json"),
                            os.path.join(SPINE_CACHE_PATH, "SpineBin"),
                            os.path.join(SPINE_CACHE_PATH, "Spine"),
                            filePath,
                        ]
                        p = subprocess.Popen(
                            SP_EXT_ARGS, stdout=subprocess.PIPE, stderr=subprocess.PIPE
                        )
                        output, error = p.communicate()
                        if p.returncode != 0:
                            raise Exception(
                                "bitcoin failed %d %s %s"
                                % (p.returncode, output, error)
                            )
                    except:
                        f = open(os.path.join(project_root, "db/alice_spine/err"), "w")
                        f.write(str(traceback.format_exc()))
                        f.close()
                        return Response(
                            response="Spine 2D builder got failed: error-81", status=500
                        )
                reply = file_get_contents(os.path.join(project_root, filepath), "rb")
                return Response(response=reply, mimetype="image/png")
            except:
                return Response(
                    response="IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-0",
                    status=500,
                )
        else:
            return Response(response="IMAGE NOT FOUND: error-5 " + dtext, status=403)
    return Response(response="IMAGE NOT FOUND: error-0 ", status=404)


@app.route("/serverbot/line/nds/soa_mst/<region>/<mstTable>")
def SOA_MST(region, mstTable):
    PrvK = env("SOA_G_PRIVATE_KEY")
    soac = SINoALICE(region=region, noLogin=True, PrvK=PrvK)
    res = soac.getMstWithPath(mstTable)
    return Response(response=json.dumps(res), status=200)


@app.route("/serverbot/line/nds/soa_<type>/<act>/<data>/<data2>")
@app.route("/serverbot/line/nds/soa_<type>/<act>/<data>")
@app.route("/serverbot/line/nds/soa_<type>/<act>")
def SOA_EN(type, act, data=None, data2=None):
    DB_KEY = "Dummy"
    try:
        if act == "get_dummy_ending_user_data" and data != None:
            PrvK = env("SOA_J_PRIVATE_KEY")
            soac = SINoALICE(env("SOA_J_AUTH_PAYLOAD"), "jp", PrvK=PrvK, noLogin=True)
            return Response(
                response=json.dumps(soac.get_dummy_ending_user_data(data)), status=200
            )

        DB_KEY = "EN"
        if type == "en":
            PrvK = env("SOA_G_PRIVATE_KEY")
            PrvK2 = env("SOA_G_PRIVATE_KEY_BETA_FOR_DEVWEBAUTH")
            soac = SINoALICE(env("SOA_G_AUTH_PAYLOAD"), "us", PrvK=PrvK2)
        elif type == "jp":
            DB_KEY = "JP"
            PrvK = env("SOA_J_PRIVATE_KEY")
            soac = SINoALICE(env("SOA_J_AUTH_PAYLOAD"), "jp", PrvK=PrvK)
        if act == "config":
            return Response(response=json.dumps(soac.getConfig()), status=200)
        elif act == "get_alice_map_list":
            return Response(response=json.dumps(soac.getAliceMapList()), status=200)
        elif act == "get_phase_no":
            return Response(response=json.dumps(soac.getPhaseNo()), status=200)
        elif act == "get_character_unique_id":
            return Response(
                response=json.dumps(soac.getPhaseCharacterUniqueId()), status=200
            )
        elif act == "get_clear_number":
            return Response(response=json.dumps(soac.get_clear_number()), status=200)
        elif act == "get_alice_summary_user_data" and data != None:
            return Response(
                response=json.dumps(soac.get_alice_summary_user_data(userId)),
                status=200,
            )
        elif act == "get_ending_user_data" and data != None:
            return Response(
                response=json.dumps(soac.get_ending_user_data(data)), status=200
            )
        elif act == "get_profile_target_data" and data != None:
            return Response(
                response=json.dumps(soac.getTargetProfileData(data)), status=200
            )
        elif act == "get_all_target_profile_data":
            if request.json:
                if request.json.get("userIds") != None:
                    userIds = request.json["userIds"]
                    return Response(
                        response=json.dumps(soac.GetAllTargetProfileData(userIds)),
                        status=200,
                    )
            return Response(response="userIds not found.", status=400)
        elif act == "get_ending_user_data_list" and data != None:
            return Response(
                response=json.dumps(soac.get_ending_user_data_list(data)), status=200
            )
        elif act == "get_alice_summary_data":
            return Response(
                response=json.dumps(soac.get_alice_summary_data()), status=200
            )
        elif act == "get_alice_area_map" and data is not None:
            return Response(response=json.dumps(soac.getAliceAreaMap(data)), status=200)
        elif act == "check":
            res = soac.getMstWithPath("check_mst_version")
            return Response(response=res["lastCreatedTime"], status=200)
        elif act == "getuserdata":
            res = soac.GetAliceTargetProfileData(483043251)
            return Response(response=json.dumps(res), status=200)
        elif act == "mst":
            res = soac.getMstWithPath(data)
            if data != "check_mst_version":
                res = res["mstList"]
            return Response(response=json.dumps(res), status=200)
        elif act == "mst_v2":
            res = soac.getMst(int(data))
            return Response(response=json.dumps(res), status=200)
        elif act == "gvg_event":
            res = soac.getGvgEventData()
            return Response(response=json.dumps(res), status=200)
        elif act == "scenario":
            res = soac.getQuestStoryMst(data, data2)
            return Response(response=json.dumps(res), status=200)
        elif act == "getalicestage" and data != None:
            AliceStageList = soac.getAliceStageList(data)
            return Response(
                response=json.dumps(AliceStageList),
                status=200,
                mimetype="application/json",
            )
        elif act == "getstagealldata" and data != None:
            AliceStageList = soac.getStageAllData(data)
            return Response(
                response=json.dumps(AliceStageList),
                status=200,
                mimetype="application/json",
            )
        elif act == "getgverankingtop":
            TO_FIND = {}
            if type == "en":
                # TO_FIND['en'] = soac
                TO_FIND["us"] = soac
            elif type == "jp":
                TO_FIND["jp"] = soac

            returnData = []
            for find_reg in TO_FIND.keys():
                soac = TO_FIND[find_reg]

                nowPage = 1
                leagueId = 1
                mainRks = soac.GetGveRankingTop(nowPage)["rankingList"]
                while mainRks:
                    returnData += mainRks
                    nowPage += 1
                    mainRks = soac.GetGveRankingTop(nowPage)["rankingList"]
                    for gdata in mainRks:
                        gdata["region"] = find_reg
            return Response(
                response=json.dumps(returnData), status=200, mimetype="application/json"
            )
        elif act == "getguildeventranking":
            TO_FIND = {}
            if type == "en":
                # TO_FIND['en'] = soac
                TO_FIND["us"] = soac
            elif type == "jp":
                TO_FIND["jp"] = soac

            returnData = {"type": "normal", "data": []}
            for find_reg in TO_FIND.keys():
                soac = TO_FIND[find_reg]

                nowPage = 1
                leagueId = 1
                mainRks = soac.getMainBattleGuildList(nowPage, leagueId)
                mainRkData = []
                rewards = soac.getGvgEventReward()
                leagueIds = []
                isMain = False
                if "gvgUltimateRewardMstList" in rewards:
                    for reward in rewards["gvgUltimateRewardMstList"]:
                        if reward["leagueId"] not in leagueIds:
                            leagueIds.append(reward["leagueId"])
                if (
                    data != "normal"
                    and mainRks
                    and "gvgMainBattleGuildList" in mainRks
                    and mainRks["gvgMainBattleGuildList"]
                ):
                    isMain = True
                    for leagueId in leagueIds:
                        nowPage = 1
                        _mainRkData = soac.getMainBattleGuildList(
                            nowPage, leagueId=leagueId
                        )["gvgMainBattleGuildList"]
                        for gdata in _mainRkData:
                            gdata["leagueId"] = leagueId
                            gdata["region"] = find_reg
                        mainRkData = _mainRkData
                        while len(_mainRkData) > 0:
                            nowPage += 1
                            _mainRkData = soac.getMainBattleGuildList(
                                nowPage, leagueId=leagueId
                            )["gvgMainBattleGuildList"]
                            for gdata in _mainRkData:
                                gdata["leagueId"] = leagueId
                                gdata["region"] = find_reg
                            mainRkData += _mainRkData
                        returnData["data"].append(mainRkData)
                    returnData["type"] = "main"
                    if "data2" not in returnData:
                        returnData["data2"] = []
                nowRank = 1
                nowPage = 1
                resText = ""
                TotalRanks = 0
                leagueId = 1
                TotalRanksList = []
                for leagueId in leagueIds:
                    nowPage = 1
                    TotalRanksList = []
                    ranks = soac.getGvgEventRanking(
                        gvgTimeType=0, pageNo=1, leagueId=leagueId
                    )
                    if len(ranks["gvgEventRankingDataList"]) >= 1:
                        while len(ranks["gvgEventRankingDataList"]) >= 1:
                            for gdata in ranks["gvgEventRankingDataList"]:
                                gdata["leagueId"] = leagueId
                                gdata["region"] = find_reg
                            TotalRanksList += ranks["gvgEventRankingDataList"]
                            TotalRanks += len(ranks["gvgEventRankingDataList"])
                            ranks = soac.getGvgEventRanking(
                                gvgTimeType=0, pageNo=nowPage + 1, leagueId=leagueId
                            )
                            nowPage += 1
                    if isMain:
                        returnData["data2"].append(TotalRanksList)
                    else:
                        returnData["data"].append(TotalRanksList)
                if len(returnData["data"]) == 0 or len(returnData["data"][0]) == 0:
                    returnData["type"] = "close"
            return Response(
                response=json.dumps(returnData), status=200, mimetype="application/json"
            )
        elif act == "getgacharate" and data != None:
            GachaRate = soac.getGachaRate(data)
            return Response(
                response=json.dumps(GachaRate["gachaRateDetail"]),
                status=200,
                mimetype="application/json",
            )

        return Response(response="{}", status=404)
    except:
        return Response(response="{}", status=500)


@app.route("/serverbot/line/nds/d4dj_<region>/<act>/<data>/<data2>")
@app.route("/serverbot/line/nds/d4dj_<region>/<act>/<data>")
@app.route("/serverbot/line/nds/d4dj_<region>/<act>")
def D4DJ_API(region, act, data=None, data2=None):
    result_queue = multiprocessing.Queue()
    process = multiprocessing.Process(
        target=GetD4DJAPIBackend, args=(result_queue, region, act, data, data2)
    )
    process.start()
    result = result_queue.get()
    if process.is_alive():
        process.join()
    return result


@app.route("/db/d4dj/images/<region>/cri/<musicId>.wav")
@app.route(
    "/db/d4dj/images/<region>/cri/preview/<musicId>.wav", defaults={"preview": True}
)
@cache.memoize(timeout=IMAGE_CACHE_TIMEOUT)
def D4DJ_CRI(musicId, preview=False, exData2="", exData3="", region=""):
    def checkAuthKey():
        _keys = dict(request.args)
        base_authKey = env("DS_WEB_GW_AUTH_KEY_SECRET")
        end_authKey = env("DS_WEB_GW_AUTH_KEY_SALT")
        if "authKey" in _keys:
            authKey = request.args.get("authKey")
            del _keys["authKey"]
            _keys2 = sorted(_keys.keys())
            ck = base_authKey
            for k in _keys2:
                if k == "payload":
                    if str(musicId) != request.args.get(k):
                        return False
                ck += k + request.args.get(k)
            ck += end_authKey
            if hashlib.md5(ck.encode()).hexdigest() == authKey:
                return True
        return False

    result_queue = multiprocessing.Queue()
    process = multiprocessing.Process(
        target=GetD4DJCriBackend,
        args=(result_queue, musicId, preview, exData2, exData3, region, checkAuthKey()),
    )
    process.start()
    result = result_queue.get()
    if process.is_alive():
        process.join()
    return result


@app.route("/db/d4dj/images/ab/<imageType>/<imageId>.png")
@app.route("/db/d4dj/images/ab/<imageType>/<imageId>/<exData>.png")
@app.route("/db/d4dj/images/ab/<imageType>/<imageId>/<exData>/<exData2>.png")
@app.route("/db/d4dj/images/ab/<imageType>/<imageId>/<exData>/<exData2>.webp")
@app.route("/db/d4dj/images/ab/<imageType>/<imageId>/<exData>/<exData2>/<exData3>.png")
@app.route("/db/d4dj/images/<region>/ab/<imageType>/<imageId>.png")
@app.route("/db/d4dj/images/<region>/ab/<imageType>/<imageId>/<exData>.png")
@app.route("/db/d4dj/images/<region>/ab/<imageType>/<imageId>/<exData>/<exData2>.png")
@app.route("/db/d4dj/images/<region>/ab/<imageType>/<imageId>/<exData>/<exData2>.webp")
@app.route(
    "/db/d4dj/images/<region>/ab/<imageType>/<imageId>/<exData>/<exData2>/<exData3>.png"
)
@cache.memoize(timeout=IMAGE_CACHE_TIMEOUT)
def D4DJ_IMG(imageType, imageId, exData="", exData2="", exData3="", region=""):
    result_queue = multiprocessing.Queue()
    process = multiprocessing.Process(
        target=GetD4DJImageBackend,
        args=(result_queue, imageType, imageId, exData, exData2, exData3, region),
    )
    process.start()
    result = result_queue.get()
    if process.is_alive():
        process.join()
    return result


@app.route("/serverbot/line/nds/ensemble/<region>/<act>")
def Ensemble(region, act, data=None, data2=None):
    if act == "get_rank":
        song_key = request.args.get("song_key")
        song_id = request.args.get("song_id")
        song_diff = request.args.get("song_diff")

        n_rank = f"{song_key}_{song_diff}"
        try:
            with ensemble_lock:
                temp_script = os.path.join(
                    project_root, "temp_Ensemble_get_rank_script.py"
                )
                result_file = os.path.join(
                    project_root, "temp_Ensemble_get_rank_res.json"
                )
                with open(temp_script, "w") as f:
                    f.write(f"""
import os
app_id = 2581050
os.environ["SteamAppId"] = str(app_id)
from api.ensemble.main_api import EnsembleGetRankAPI

e_api = EnsembleGetRankAPI()
ranks = e_api.GetRanks('{n_rank}')
with open('{result_file}', 'w') as out_file:
    out_file.write(json.dumps(ranks))
                    """)
                arrr = ["runas", "/trustlevel:0x20000", f'"python {temp_script}"']
                push2Discord("Ensemble 後端(get_rank)", " ".join(arrr))
                p = subprocess.Popen(
                    arrr, stdout=subprocess.PIPE, stderr=subprocess.PIPE
                )
                output, error = p.communicate()
                p.wait()
                with open(result_file, "r") as f:
                    ranks = json.load(f)
                    payloads = {
                        "song_key": song_key,
                        "song_id": song_id,
                        "song_diff": song_diff,
                        "ranks": ranks,
                        "region": region,
                    }
                    r = requests.post(
                        "http://localhost/gw_dev/ensemble/api/store_song_ranking",
                        data=json.dumps(payloads),
                        headers={"Content-type": "application/json"},
                    )
        except subprocess.CalledProcessError as e:
            push2Discord(
                "Ensemble 後端(get_rank)",
                f"is_admin: {ctypes.windll.shell32.IsUserAnAdmin()}temp_script:"
                + temp_script
                + "\n"
                + str(e)
                + str(e.stderr),
            )

        except Exception:
            push2Discord("Ensemble 後端(get_rank)", str(traceback.format_exc()))


@app.route("/serverbot/line/nds/pjsk_<region>/<act>")
@app.route("/serverbot/line/nds/pjsk_<region>/<act>/<data>")
@app.route("/serverbot/line/nds/pjsk_<region>/<act>/<data>/<data2>")
def PJSK(region, act, data=None, data2=None):
    result_queue = multiprocessing.Queue()
    process = multiprocessing.Process(
        target=GetPjskAPIBackend, args=(result_queue, region, act, data, data2)
    )
    process.start()
    result = result_queue.get()
    if process.is_alive():
        process.join()
    return result


def GetD4DJAPIBackend(result_queue, region, act, data=None, data2=None):
    try:
        if region == "tw":
            return result_queue.put(
                Response(response="", status=500, mimetype="application/json")
            )
        try:
            if act == "sc":
                tokens = [env("D4_TW_AUTH_TOKEN")]
                if region == "en":
                    tokens = [env("D4_EN_AUTH_TOKEN")]
                elif region == "jp":
                    tokens = [env("D4_JP_AUTH_TOKEN")]
                try:
                    D4DJClient = DoroJark("", region=region)
                    if data == "event_ranking" and data2 is not None:
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetEventRankings(int(data2))
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    if data == "rave_event_ranking" and data2 is not None:
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetRaveEventRanking(int(data2))
                        resp = []
                        for i in events:
                            if isinstance(i, dict):
                                resp2 = {"_keys": []}
                                for i2 in i.keys():
                                    a, b = i2
                                    _k = a
                                    if b != 0:
                                        _k = f"{a}_{b}"
                                    resp2[_k] = i[i2]
                                    resp2["_keys"].append(i2)
                                resp.append(resp2)
                            else:
                                resp.append(i)
                        resp = {"type": "rave", "data": resp}
                        return result_queue.put(
                            Response(
                                response=json.dumps(resp),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_shift_info" and data2 is not None:
                        _data = data2.split("+")
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetShiftInfo(int(_data[0]), int(_data[1]))
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_shift_info_v2" and data2 is not None:
                        _data = data2.split("+")
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetShiftInfoV2(
                            int(_data[0]), int(_data[1]), int(_data[2])
                        )
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_active_bosses" and data2 is not None:
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetActiveBossesAsync(int(data2))
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_gacha_status":
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetGachaStatusAsync()
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_home_data":
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetHomeData()
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_full_user_info":
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetFullUserInfo()
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_active_bosses" and data2 is not None:
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetActiveBossesAsync(int(data2))
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "process_tutorial_phase" and data2 is not None:
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.ProcessTutorialPhaseAsync(int(data2))
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_raid2" and data2 is not None:
                        _data = data2.split("+")
                        bossid = int(_data[0])
                        n = int(_data[1])
                        D4DJClient.Login(tokens[0], None)
                        c = 0
                        ALL = []
                        MAX_COUNT = 0
                        while True:
                            if c > MAX_COUNT:
                                break
                            events = D4DJClient.GetRaidBossRankingAsync(bossid, n)
                            if len(events[0][1]) > 0:
                                ALL.append({"bossId": bossid, "seq": n, "res": events})
                                n += 1
                                c += 1
                            else:
                                break
                        resp = {"count": c, "data": ALL}
                        return result_queue.put(
                            Response(
                                response=json.dumps(resp),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_raid" and data2 is not None:
                        _data = data2.split("+")
                        bossid = int(_data[0])
                        n = int(_data[1])
                        D4DJClient.Login(tokens[0], None)
                        events = D4DJClient.GetRaidBossRankingAsync(bossid, n)
                        return result_queue.put(
                            Response(
                                response=json.dumps(events),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    elif data == "get_user_id_4_player_id":
                        try:
                            playerId = request.args.get("playerId")
                            D4DJClient.Login(tokens[0], None)
                            userid = D4DJClient.GetUserIdFromPlayerId(playerId)
                            return result_queue.put(
                                Response(
                                    response=json.dumps(
                                        {"userId": userid, "playerId": playerId}
                                    ),
                                    status=200,
                                    mimetype="application/json",
                                )
                            )
                        except ApiStatusError as e:
                            if e.code == 201:
                                return result_queue.put(
                                    Response(
                                        response=json.dumps(
                                            {"error": "user not found"}
                                        ),
                                        status=404,
                                        mimetype="application/json",
                                    )
                                )
                            raise e
                    elif data == "get_user_detail_profile":
                        try:
                            userId = int(request.args.get("userId", 0))
                            D4DJClient.Login(tokens[0], None)
                            userProfile = D4DJClient.GetUserDetailProfile(userId)
                            return result_queue.put(
                                Response(
                                    response=json.dumps(userProfile),
                                    status=200,
                                    mimetype="application/json",
                                )
                            )
                        except ApiStatusError as e:
                            if e.code == 201:
                                return result_queue.put(
                                    Response(
                                        response=json.dumps(
                                            {"error": "user not found"}
                                        ),
                                        status=404,
                                        mimetype="application/json",
                                    )
                                )
                            raise e
                    elif data == "get_music_info":
                        try:
                            musicId = int(request.args.get("musicId", 0))
                            D4DJClient.Login(tokens[0], None)
                            hid = D4DJClient.GetMusicInfoAsync(musicId)

                            rround = D4DJClient.MusicEncryptLogic__GetRound(hid[1])
                            key = D4DJClient.MusicEncryptLogic__Xorshift(
                                hid[0], rround
                            )[2:]
                            if len(key) > 16:
                                raise ValueError(f"Key: {key} is Invlid")
                            while len(key) < 16:
                                key = "0" + key
                            return result_queue.put(Response(response=key, status=200))
                        except ApiStatusError as e:
                            if e.code == 201:
                                return result_queue.put(
                                    Response(
                                        response=json.dumps(
                                            {"error": "user not found"}
                                        ),
                                        status=404,
                                        mimetype="application/json",
                                    )
                                )
                            raise e
                except Exception:
                    push2Discord(
                        f"D4DJ 後端 ({region})",
                        f"PATH: {data}\ndata: {data2}\nerror: {str(traceback.format_exc())}",
                    )
                return result_queue.put(
                    Response(
                        response=json.dumps({"error": "not found"}),
                        status=404,
                        mimetype="application/json",
                    )
                )
            elif act == "sce":
                tokens = [env("D4_TW_AUTH_TOKEN")]
                if region == "en":
                    tokens = [env("D4_EN_AUTH_TOKEN")]
                elif region == "jp":
                    tokens = [env("D4_JP_AUTH_TOKEN")]
                try:
                    D4DJClient = DoroJark("", region=region)
                    D4DJClient.Login(tokens[0], None)
                except Exception:
                    push2Discord(
                        f"D4DJ Sec ({region})",
                        f"PATH: {data}\ndata: {data2}\nerror: ```py\n{str(traceback.format_exc())}\n```",
                    )
                ab_key = f"adv/ondemand/scenario/sce_{data}.sce"
                iOSResourceList = D4DJClient.GetRealAssetData("iOSResourceList")
                dec = D4DJClient.DecodeEncData(iOSResourceList)
                fixed_region = ""
                if region != "tw":
                    fixed_region = f"_{region}"
                if dec and ab_key in dec:
                    AssetBundles = D4DJClient.GetRealAssetData(ab_key, "")
                    dec = D4DJClient.DecodeEncData(AssetBundles, True)
                    return result_queue.put(Response(response=dec, status=200))
            elif act == "mst":
                tokens = [env("D4_TW_AUTH_TOKEN")]
                if region == "en":
                    tokens = [env("D4_EN_AUTH_TOKEN")]
                elif region == "jp":
                    tokens = [env("D4_JP_AUTH_TOKEN")]
                try:
                    D4DJClient = DoroJark("", region=region)
                    D4DJClient.Login(tokens[0], None)
                except Exception as ex:
                    if str(ex) != "ApiStatusCode: 106":
                        push2Discord(
                            f"D4DJ Mst ({region})",
                            f"PATH: {data}\nerror: ```py\n{str(traceback.format_exc())}\n```",
                        )
                        push2Discord(
                            f"D4DJ Mst ({region})", f"path: {data}\nerror: {ex}"
                        )
                if data == "resource":
                    CharacterMaster = D4DJClient.GetRealAssetData("iOSResourceList")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "charactermaster":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/CharacterMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "cardmaster":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/CardMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "character_episode_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/CharacterEpisodeMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "raid_boss_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/RaidBossMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "rarity_master":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/RarityMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "club_item_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/ClubItemMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "passive_skill_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/PassiveSkillMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "card_stack_item_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/CardStackItemMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "skill_master":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/SkillMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "stock_master":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/StockMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "club_item_detail_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/ClubItemDetailMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    newd = {}
                    for i in dec.keys():
                        _k = f"{i[0]}_{i[1]}"
                        _v = dec[i]
                        newd[_k] = _v
                    return result_queue.put(
                        Response(
                            response=json.dumps(newd),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "event_login_bonus_item_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventLoginBonusItemMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    newd = {}
                    for i in dec.keys():
                        _k = f"{i[0]}_{i[1]}_{i[2]}"
                        _v = dec[i]
                        newd[_k] = _v
                    return result_queue.put(
                        Response(
                            response=json.dumps(newd),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "eventmaster":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/EventMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "eventmedleysetlistmaster":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventMedleySetlistMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "eventpointrewardmaster":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventPointRewardMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "eventepisodemaster":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventEpisodeMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "episode_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EpisodeMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)

                    newd = {}
                    for i in dec.keys():
                        _k = f"{i[0]}_{i[1]}"
                        _v = dec[i]
                        newd[_k] = _v
                    return result_queue.put(
                        Response(
                            response=json.dumps(newd),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "growth_episode_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/GrowthEpisodeMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "eventrankingrewardmaster":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventRankingRewardMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "event_rave_shift_ranking_reward_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventRaveShiftRankingRewardMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "event_rave_split_ranking_reward_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventRaveSplitRankingRewardMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "event_rave_reward_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventRaveRewardMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "musicmaster":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/MusicMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "poker_coin_multiplier":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/PokerCoinMultiplierMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "poker_character_hand":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/PokerCharacterHandMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "honor":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/HonorMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "event_aggregation_base":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventAggregationBaseMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "event_aggregation_term_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventAggregationTermMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "event_specific_bonus_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/EventSpecificBonusMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "gacha_master":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/GachaMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "gacha_table_rate_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/GachaTableRateMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "gacha_draw_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/GachaDrawMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "gacha_table_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/GachaTableMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "gacha_bonus_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/GachaBonusMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    newd = {}
                    for i in dec.keys():
                        _k = f"{i[0]}_{int(i[1])}"
                        _v = dec[i]
                        newd[_k] = _v
                    return result_queue.put(
                        Response(
                            response=json.dumps(newd),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "title_display_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/TitleDisplayMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "card_display_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/CardDisplayMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "chart_master":
                    CharacterMaster = D4DJClient.GetRealAssetData("Master/ChartMaster")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "hidden_music_mix_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/HiddenMusicMixMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "login_bonus_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/LoginBonusMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    return result_queue.put(
                        Response(
                            response=json.dumps(dec),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "login_bonus_item_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/LoginBonusItemMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    newd = {}
                    for i in dec.keys():
                        _k = f"{i[0]}_{i[1]}"
                        _v = dec[i]
                        newd[_k] = _v
                    return result_queue.put(
                        Response(
                            response=json.dumps(newd),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data == "music_mix_master":
                    CharacterMaster = D4DJClient.GetRealAssetData(
                        "Master/MusicMixMaster"
                    )
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    newd = {}
                    for i in dec.keys():
                        _k = f"{i[0]}_{i[1]}"
                        _v = dec[i]
                        newd[_k] = _v
                    return result_queue.put(
                        Response(
                            response=json.dumps(newd),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif data is not None and "_" in data:
                    mst_name = ""
                    mst_name = "".join(part.capitalize() for part in data.split("_"))
                    CharacterMaster = D4DJClient.GetRealAssetData(f"Master/{mst_name}")
                    dec = D4DJClient.DecodeEncData(CharacterMaster)
                    newd = {}
                    for i in dec.keys():
                        _v = dec[i]
                        if type(i) == tuple:
                            _k = "_".join(str(num) for num in i)
                        else:
                            newd = dec
                            break
                        newd[_k] = _v
                    return result_queue.put(
                        Response(
                            response=json.dumps(newd),
                            status=200,
                            mimetype="application/json",
                        )
                    )
            elif act == "test" and data is not None:
                return result_queue.put(
                    Response(
                        response=data,
                        status=200,
                    )
                )
            return result_queue.put(Response(response="{}", status=404))
        except:
            push2Discord(
                f"D4DJ 後端 ({region})",
                f"PATH: {data}\ndata: {data2}\nerror: ```py\n{str(traceback.format_exc())}\n```",
            )
            return result_queue.put(Response(response="{}", status=500))
    except Exception:
        push2Discord(
            "GetD4DJAPIBackend", f"ERROR: ```py\n{str(traceback.format_exc())}\n```"
        )
        return result_queue.put(
            Response(response="IMAGE NOT FOUND: error-20", status=500)
        )


@cache.memoize(timeout=30)
def GetD4DJCriBackend(
    result_queue,
    musicId,
    preview=False,
    exData2="",
    exData3="",
    region="",
    isAuthVeify=False,
):
    try:
        try:
            region = region.split("4")[1]
        except Exception:
            region = ""
        if region == "":
            region = "tw"
        tokens = [env("D4_TW_AUTH_TOKEN")]
        if region == "en":
            tokens = [env("D4_EN_AUTH_TOKEN")]
        elif region == "jp":
            tokens = [env("D4_JP_AUTH_TOKEN")]
        D4DJClient = DoroJark("", region=region)
        try:
            musicId = int(musicId)
            _musicId = str(musicId)
            while len(_musicId) < 7:
                _musicId = "0" + _musicId
            cri_base_path = os.path.join(project_root, "db", "d4dj", "cri")
            filePath = os.path.join(cri_base_path, f"{_musicId}.wav")
            filePath_mp3 = os.path.join(cri_base_path, f"{_musicId}.mp3")
            filePath_webm = os.path.join(cri_base_path, f"{_musicId}.webm")
            filePath4preview = os.path.join(cri_base_path, f"{_musicId}_preview.wav")
            filePath4preview_mp3 = os.path.join(
                cri_base_path, f"{_musicId}_preview.mp3"
            )
            filePath4preview_webm = os.path.join(
                cri_base_path, f"{_musicId}_preview.webm"
            )
            ffmpeg = "ffmpeg"  # os.path.join(project_root, 'ffmpeg.exe')

            if preview:
                if is_file_exists(filePath4preview_webm):
                    reply = file_get_contents(filePath4preview_webm, "rb")
                    return result_queue.put(
                        Response(
                            response=reply,
                            mimetype="audio/webm",
                            headers={"cache-control": "public, max-age=604800"},
                        )
                    )
            else:
                if not isAuthVeify:
                    return result_queue.put(Response(response="unauth", status=403))
                if is_file_exists(filePath_webm):
                    reply = file_get_contents(filePath_webm, "rb")
                    return result_queue.put(
                        Response(
                            response=reply,
                            mimetype="audio/webm",
                            headers={"cache-control": "public, max-age=604800"},
                        )
                    )
            try:
                D4DJClient.Login(tokens[0], None)
            except NotImplementedError:
                pass
            except Exception:
                push2Discord(
                    f"D4DJ CRI ({region})",
                    f"error: ```py\n{str(traceback.format_exc())}\n```",
                )
            hid = D4DJClient.GetMusicInfoAsync(musicId)
            cri_data = D4DJClient.dlAndDecodeMusicData(musicId, hid[0], hid[1])
            print(f"cri_data: {musicId} {hid}")
            if cri_data is not None:
                reply = None
                reply_a = None
                reply_b = None

                with open(filePath, "wb") as f:
                    f.write(cri_data)
                file_put_contents(filePath, cri_data)

                cmd_args = [
                    ffmpeg,
                    "-y",
                    "-i",
                    filePath,
                    filePath_webm,
                ]
                p = subprocess.Popen(cmd_args)
                p.wait()
                with open(filePath_webm, "rb") as f:
                    reply_a = f.read()
                    file_put_contents(filePath_webm, reply_a)

                cmd_args = [
                    ffmpeg,
                    "-y",
                    "-i",
                    filePath,
                    "-c:a",
                    "copy",
                    "-ss",
                    "2.5",
                    "-t",
                    "15",
                    filePath4preview,
                ]
                p = subprocess.Popen(cmd_args)
                p.wait()

                cmd_args = [
                    ffmpeg,
                    "-y",
                    "-i",
                    filePath4preview,
                    filePath4preview_webm,
                ]
                p = subprocess.Popen(cmd_args)
                p.wait()

                with open(filePath4preview_webm, "rb") as f:
                    reply_b = f.read()
                    file_put_contents(filePath4preview_webm, reply_b)

                if preview:
                    reply = reply_b
                else:
                    reply = reply_a
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="audio/webm",
                        headers={"cache-control": "public, max-age=604800"},
                    )
                )
                return result_queue.put(
                    Response(response="No Entity (e: 89)", status=404)
                )
            return result_queue.put(Response(response="No Entity (e: 7)", status=404))
        except Exception:
            push2Discord(
                f"D4DJ CRI - {region}",
                f"err: ```py\n{str(traceback.format_exc())}\n```",
            )
            return result_queue.put(Response(response="No Entity (e: 20)", status=404))
        return result_queue.put(Response(response="No Entity", status=404))
    except Exception:
        push2Discord(
            "GetD4DJCriBackend", f"ERROR: ```py\n{str(traceback.format_exc())}\n```"
        )
        return result_queue.put(
            Response(response="IMAGE NOT FOUND: error-20", status=500)
        )


@cache.memoize(timeout=30)
def GetD4DJImageBackend(
    result_queue, imageType, imageId, exData="", exData2="", exData3="", region=""
):
    try:
        try:
            region = region.split("4")[1]
        except Exception:
            region = ""
        if region == "":
            region = "tw"
        fixed_region = ""
        if region != "tw":
            fixed_region = f"_{region}"
        ab_key = None
        file_name = None
        isAssetBundles = False
        if imageType == "_":
            file_name = f"_/{imageId}"
        elif imageType == "chart_view":
            CHART_ID = imageId
            DIFF = exData
            VIEW_VER = exData2
            VIEW_VERS = {
                "1": "v1.0.0",
                "3": "v1.0.3",
                "4": "v1.0.4",
                "5": "v1.0.5",
                "6": "v1.0.6",
            }
            while len(CHART_ID) < 7:
                CHART_ID = f"0{CHART_ID}"
            if DIFF not in ["1", "2", "3", "4"]:
                return result_queue.put(
                    Response(response="No Entity (e: 34)", status=404)
                )
            else:
                CHART_ID = f"{CHART_ID}{DIFF}"
            if len(CHART_ID) != 8:
                return result_queue.put(
                    Response(response="No Entity (e: 35)", status=404)
                )
            if VIEW_VER not in VIEW_VERS:
                return result_queue.put(
                    Response(response="No Entity (e: 39)", status=404)
                )
            savePath = os.path.join(
                project_root, f"db/d4dj{fixed_region}/chart/{VIEW_VER}"
            )
            if not os.path.exists(savePath):
                os.makedirs(savePath)
            filePath = os.path.join(savePath, f"chart_{CHART_ID}.png")
            filePath_webp = os.path.join(savePath, f"chart_{CHART_ID}.webp")
            data_cache_path = os.path.join(
                project_root,
                "db",
                f"d4dj{fixed_region}",
                "chart_data",
                f"chart_{CHART_ID}.json",
            )
            if is_file_exists(filePath_webp):
                reply = file_get_contents(filePath_webp, "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="image/webp",
                        headers={"cache-control": "max-age=31536000"},
                    )
                )
            if is_file_exists(filePath):
                reply = file_get_contents(filePath, "rb")
                with io.BytesIO(reply) as byte_stream:
                    im = Image.open(byte_stream)
                    with io.BytesIO() as output_stream:
                        im.save(output_stream, "webp")
                        output_stream.seek(0)
                        file_put_contents(filePath_webp, output_stream.getvalue())
                        remove_file(filePath)
                        reply = file_get_contents(filePath_webp, "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="image/webp",
                        headers={"cache-control": "max-age=31536000"},
                    )
                )
            bk_data = None
            try:
                if is_file_exists(data_cache_path):
                    chart_data = json.loads(file_get_contents(data_cache_path))
                else:
                    D4DJClient = DoroJark("", region=region)
                    chart_data = D4DJClient.GetRealAssetData(
                        f"ondemand/chart/chart_{CHART_ID}", ""
                    )
                    chart_data = D4DJClient.DecodeEncData(chart_data)
                    file_put_contents(data_cache_path, json.dumps(chart_data))
                bk_data = chart_data
                chart = Chart(chart_data)
                if chart.APP_VER != VIEW_VERS[VIEW_VER]:
                    return result_queue.put(
                        Response(response="No Entity (e: 41)", status=410)
                    )
                img = chart.renderTo(None)
                img_bytes = dump_pil2bytes(img, "webp", quality=100)
                file_put_contents(filePath_webp, img_bytes)
                if is_file_exists(filePath_webp):
                    reply = file_get_contents(filePath_webp, "rb")
                    return result_queue.put(
                        Response(
                            response=reply,
                            mimetype="image/webp",
                            headers={"cache-control": "max-age=31536000"},
                        )
                    )
                return result_queue.put(
                    Response(response="No Entity (e: 44)", status=404)
                )
            except NotImplementedError:
                pass
            except Exception as ex:
                if str(ex) != "resp not 200":
                    push2Discord(
                        f"D4DJ CHART VIEW ({region})",
                        f"CHART_ID: {CHART_ID}\nerror: {str(traceback.format_exc())}\n{str(bk_data)[:50]}",
                    )
            return result_queue.put(Response(response="No Entity (e: 31)", status=404))
        elif imageType == "chara_stand_up":
            while len(imageId) < 3:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/character/character_stand_up_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "chara_icon":
            while len(imageId) < 3:
                imageId = f"0{imageId}"
            ab_key = f"adv/ondemand/chara_icon/adv_icon_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "chara_profile":
            while len(imageId) < 3:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/character_profile/character_profile_{imageId}.jpg"
            file_name = ab_key[:-3]
        elif imageType == "exchange_shop":
            while len(imageId) < 4:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/exchange_shop/exchange_shop_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "raid_room_banner":
            ab_key = f"ondemand/raid_room_banner/raid_room_banner_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "raid_boss_result":
            ab_key = f"ondemand/event/raid_boss/raid_boss_result_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "raid_boss_name":
            ab_key = (
                f"ondemand/event/raid_boss/Event_Raid_Result_BossName_{imageId}.png"
            )
            file_name = ab_key[:-3]
        elif imageType == "raid_boss":
            ab_key = f"ondemand/event/raid_boss/raid_boss_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "multi_room_banner":
            ab_key = f"ondemand/multi_room_banner/multi_room_banner_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "honor":
            while len(imageId) < 6:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/honor/honor_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "chara_rank_header":
            while len(imageId) < 3:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/character/character_rank_header_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "stock_icon":
            while len(imageId) < 5:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/stock_icon/stock_icon_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "gacha_banner":
            while len(imageId) < 5:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/gacha/top/banner/{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "chara_ficon":
            ab_key = f"ondemand/cloth_scene_icon/character_faceicon_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "point_type_icon":
            ab_key = f"ondemand/event/point_type_icon/{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "login_bonus":
            while len(imageId) < 4:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/loginBonus/loginBonus_{imageId}.jpg"
            file_name = ab_key[:-3]
        elif imageType == "clubitem":
            while len(imageId) < 6:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/clubitem/clubitem_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "clubitem_icon":
            while len(imageId) < 6:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/clubitem/clubitem_icon_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "login_bonus_bg":
            while len(imageId) < 4:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/loginBonus/loginBonus_BG_{imageId}.jpg"
            file_name = ab_key[:-3]
        elif imageType == "music_jacket":
            while len(imageId) < 7:
                imageId = f"0{imageId}"
            ab_key = f"music_jacket/music_jacket_{imageId}.jpg"
            file_name = ab_key[:-3]
        elif imageType == "rave_trend_icon":
            ab_key = f"ondemand/event/rave_trend_icon/Rave_TrendIcon_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "card_bicon":
            while len(imageId) < 9:
                imageId = f"0{imageId}"
            if exData == "":
                exData = "0"
            ab_key = f"ondemand/card_bigIcon/card_bigIcon_{imageId}_{exData}.jpg"
            file_name = ab_key[:-3]
        elif imageType == "card_ticon":
            while len(imageId) < 9:
                imageId = f"0{imageId}"
            if exData == "":
                exData = "0"
            ab_key = (
                f"AssetBundles/iOS/ondemand_card_chara_transparent_{imageId}_{exData}"
            )
            file_name = f"assets/assetbundles/card_chara_transparent/card_chara_transparent_{imageId}_{exData}"
            isAssetBundles = True
        elif imageType == "card_icon":
            while len(imageId) < 9:
                imageId = f"0{imageId}"
            if exData == "":
                exData = "0"
            if int(exData) > 1:
                exData = 1
            ab_key = f"ondemand/card_icon/card_icon_{imageId}_{exData}.jpg"
            file_name = ab_key[:-3]
        elif imageType == "card_chara":
            while len(imageId) < 9:
                imageId = f"0{imageId}"
            if exData == "":
                exData = "0"
            ab_key = f"ondemand/card_chara/card_chara_{imageId}_{exData}.jpg"
            file_name = ab_key[:-3]
        elif imageType == "card_chara_sd":
            while len(imageId) < 9:
                imageId = f"0{imageId}"
            if exData == "":
                exData = "00"
            ab_key = f"ondemand/sd_card_chara/sd_card_chara_{imageId}_{exData}.png"
            file_name = ab_key[:-3]
        elif imageType == "aop":
            while len(imageId) < 3:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/assist_option_preset/assist_option_preset_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "event_banner":
            ab_key = f"ondemand/event/event_{imageId}/banner_event.png"
            file_name = ab_key[:-3]
        elif imageType == "event_banner_logo":
            ab_key = f"ondemand/event/event_{imageId}/title_logo.png"
            file_name = ab_key[:-3]
        elif imageType == "event_banner_bg":
            ab_key = f"ondemand/event/event_{imageId}/background.jpg"
            file_name = ab_key[:-3]
        elif imageType == "event_result_banner":
            while len(imageId) < 4:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/banner/banner_event_{imageId}_result.png"
            file_name = ab_key[:-3]
        elif imageType == "event_notice_banner":
            ab_key = f"ondemand/event/event_{imageId}/banner_event_notice.png"
            file_name = ab_key[:-3]
        elif imageType == "banner4event":
            while len(imageId) < 4:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/banner/banner_event_{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "banner_event_result":
            ab_key = f"ondemand/event/event_{imageId}/banner_event_result.png"
            file_name = ab_key[:-3]
        elif imageType == "live_sc":
            while len(imageId) < 3:
                imageId = f"0{imageId}"
            ab_key = f"LiveStartCutin/06/LiveStartChara{imageId}.png"
            file_name = ab_key[:-3]
        elif imageType == "stamp":
            while len(imageId) < 5:
                imageId = f"0{imageId}"
            ab_key = f"ondemand/stamp/stamp_{imageId}.png"
            file_name = ab_key[:-3]
        if file_name is not None:
            if file_name[-1] == ".":
                file_name = file_name[:-1]  # patch
            filePath = os.path.join(
                project_root, f"./db/d4dj{fixed_region}/{file_name}.png"
            )
            if ab_key is not None and ab_key[-3:] == "jpg":
                filePath = os.path.join(
                    project_root, f"./db/d4dj{fixed_region}/{file_name}.jpg"
                )
            filePath_webp = os.path.join(
                project_root, f"./db/d4dj{fixed_region}/{file_name}.webp"
            )
            if is_file_exists(filePath_webp):
                reply = file_get_contents(filePath_webp, "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="image/webp",
                        headers={"cache-control": "max-age=31536000"},
                    )
                )
            if is_file_exists(filePath):
                reply = file_get_contents(filePath, "rb")
                with io.BytesIO(reply) as byte_stream:
                    im = Image.open(byte_stream)
                    with io.BytesIO() as output_stream:
                        im.save(output_stream, "webp")
                        output_stream.seek(0)
                        file_put_contents(filePath_webp, output_stream.getvalue())
                        remove_file(filePath)
                        reply = file_get_contents(filePath_webp, "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="image/webp",
                        headers={"cache-control": "max-age=31536000"},
                    )
                )
        if ab_key is not None and region != "tw":
            if not isAssetBundles:
                filePath = os.path.join(
                    project_root, f"./db/d4dj{fixed_region}/{ab_key}"
                )
            filePath2 = os.path.join(
                project_root, f"./db/d4dj{fixed_region}/assets/{ab_key}"
            )
            if is_file_exists(filePath):
                reply = file_get_contents(filePath, "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="image/png",
                        headers={"cache-control": "max-age=31536000"},
                    )
                )
            if is_file_exists(filePath2):
                reply = file_get_contents(filePath2, "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="image/png",
                        headers={"cache-control": "max-age=31536000"},
                    )
                )
            check = True
            err_info = ""
            try:
                try:
                    D4DJClient = DoroJark("", region=region)
                except NotImplementedError:
                    pass
                except Exception as ex:
                    push2Discord(
                        f"D4DJ 資源 ({region})", f"ab_key: {ab_key}\nerror: {ex}"
                    )
                AssetBundles = D4DJClient.GetRealAssetData(ab_key, "")
                dec = D4DJClient.DecodeEncData(AssetBundles, True)
                if isAssetBundles:
                    url = f"{INORI_SEKAI}?db=d4dj{fixed_region}"
                    dcheck = decode_by_unity(dec, "db", f"d4dj{fixed_region}")
                    if dcheck is not None:
                        if is_file_exists(filePath) or is_file_exists(filePath2):
                            reply = file_get_contents(filePath, "rb")
                            return result_queue.put(
                                Response(
                                    response=reply,
                                    mimetype="image/png",
                                    headers={"cache-control": "max-age=31536000"},
                                )
                            )
                        else:
                            push2Discord(
                                f"D4DJ 資源 ({region})",
                                f"path: `{request.full_path}\n`ab_key: `{ab_key}`\nfilePath: `{filePath}`\nfilePath: `{filePath2}`",
                            )
                            return result_queue.put(
                                Response(
                                    response="IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-7",
                                    status=400,
                                )
                            )
                    else:
                        fileName = os.path.basename(filePath)
                        file_put_contentsV2(filePath[: -len(fileName)], "rrr", dec)
                        return result_queue.put(
                            Response(
                                response=f"IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-9 ({dcheck.status_code})",
                                status=503,
                            )
                        )
                else:
                    fileName = os.path.basename(filePath)
                    file_put_contentsV2(filePath[: -len(fileName)], fileName, dec)
            except Exception as e:
                check = False
                err_info = e
            if check:
                if is_file_exists(filePath):
                    reply = file_get_contents(filePath, "rb")
                    return result_queue.put(
                        Response(response=reply, mimetype="image/png")
                    )
                else:
                    return result_queue.put(
                        Response(
                            response="IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-2",
                            status=400,
                        )
                    )
            else:
                print(f"[D4DJ IMG]({region}, {err_info})")
                redir = redirect(
                    "https://www.deachsword.com/web/img/apple/404.webp", code=303
                )
                redir.headers["x-ds-msg"] = (
                    f"IMAGE NOT FOUND: error-1 ({region}, {err_info})"
                )
                redir.headers["x-ds-path"] = f"{filePath}"
                return result_queue.put(redir)
                return result_queue.put(
                    Response(
                        response=f"IMAGE NOT FOUND: error-1 ({region}, {err_info})",
                        status=503,
                    )
                )
        else:
            return result_queue.put(
                Response(response="IMAGE NOT FOUND: error-0", status=404)
            )
    except Exception:
        push2Discord(
            "GetD4DJImageBackend", f"ERROR: ```py\n{str(traceback.format_exc())}\n```"
        )
        return result_queue.put(
            Response(response="IMAGE NOT FOUND: error-20", status=500)
        )


@app.route("/alice_spine_gateway/pjsk/<path:assetbundleName>", host="python:5000")
def PJSK_Spine(assetbundleName):
    file_dir = os.path.join(project_root, "db", "pjsk_spine", assetbundleName)
    gw_dir = os.path.join(project_root, "api", "alice-spine-gate", ".cache")

    if folder_exists_and_not_empty(file_dir):
        push2Discord("PJSK_Spine", f"內容已鎖定: {assetbundleName}")
        return Response(status=423)

    if not os.path.exists(gw_dir):
        with sekai_lock:
            cl = SekaiP("", "", noLogin=True)
            asset, assetData = cl.getAssetBundleRealtime(assetbundleName)
            if asset is None:
                push2Discord("PJSK_Spine", f"未知資源: {assetbundleName}")
                return Response(status=404)
            os.makedirs(gw_dir)
            assets = decode_by_unity(
                asset,
                "db",
                "pjsk_spine",
                "2022.3.21f1",
                ["Texture2D", "TextAsset"],
                put_file=False,
            )

            gw_atlas_file = os.path.join(
                "/alice-spine-gate", ".cache", "sekai_atlas.atlas"
            )
            gw_skel_file = os.path.join("/alice-spine-gate", "v2_sd_main.json")
            for asset in assets.keys():
                file_name = os.path.basename(asset)
                gw_atlas_file_path = os.path.join(gw_dir, file_name)

                writeMode = "w"
                if gw_atlas_file_path.endswith(".atlas"):
                    gw_atlas_file = os.path.join(
                        "/alice-spine-gate", ".cache", file_name
                    )
                else:
                    writeMode = "wb"
                with open(gw_atlas_file_path, writeMode) as f:
                    f.write(assets[asset])

            cmd = [
                "docker",
                "exec",
                "app-alice-spine-gate-1",
                "node",
                "cli/spine-cli-v2.js",
                "render-spine-official",
                gw_atlas_file,
                gw_skel_file,
                "--output",
                "/alice-spine-gate/.cache/out",
            ]
            result = subprocess.run(cmd, capture_output=True, text=True)
            if result.returncode != 0:
                push2Discord("PJSK_Spine", f"操作錯誤: {str(result.stderr)}")
                shutil.rmtree(gw_dir)
                return json.dumps({"error": str(result.stderr)})

            out_dir = os.path.join(gw_dir, "out")
            out_files = os.listdir(out_dir)
            for out_file in out_files:
                file_name = os.path.splitext(out_file)[0]
                out_file_path = os.path.join(out_dir, out_file)
                save_path = os.path.join(file_dir, f"{file_name}.webp")
                im = Image.open(out_file_path)
                with io.BytesIO() as output_stream:
                    im.save(output_stream, "webp")
                    output_stream.seek(0)
                    file_put_contents(save_path, output_stream.getvalue())
            shutil.rmtree(gw_dir)
            return json.dumps({"results": out_files, "out": file_dir})
    mtime = os.path.getmtime(gw_dir)
    if time.time() - mtime >= 60 * 3:
        push2Discord(
            "PJSK_Spine",
            f"強制刪除快取: \n快取時間: <t:{int(mtime)}>\n刪除時間: <t:{int(time.time())}>",
        )
        shutil.rmtree(gw_dir)
    return json.dumps(
        {"last-cache": mtime, "curr-cache": time.time(), "error": "temp failed."}
    )


@app.route("/db/pjsk/images/ab/<imageType>/<imageId>.ttf")
@app.route("/db/pjsk/images/ab/<imageType>/<imageId>.otf")
@app.route("/db/pjsk/images/ab/<imageType>/<imageId>.png")
@app.route("/db/pjsk/images/ab/<imageType>/<imageId>/<exData>.png")
@app.route("/db/pjsk/images/ab/<imageType>/<imageId>/<exData>/<exData2>.png")
@app.route("/db/pjsk/images/ab/<imageType>/<imageId>/<exData>/<exData2>.webp")
@app.route("/db/pjsk/images/ab/<imageType>/<imageId>/<exData>/<exData2>/<exData3>.png")
def PJSK_IMG(imageType, imageId, exData="", exData2="", exData3=""):
    result_queue = multiprocessing.Queue()
    process = multiprocessing.Process(
        target=GetPjskImageBackend,
        args=(result_queue, imageType, imageId, exData, exData2, exData3),
    )
    process.start()
    result = result_queue.get()
    if process.is_alive():
        process.join()
    return result


def GetPjskAPIBackend(result_queue, region, act, data=None, data2=None):
    try:
        pjsk_tw_token = env("PJSK_TW_AUTH_TOKEN")
        pjsk_tw_getdata_token = env("PJSK_TW_AUTH_TOKEN_4_ADMIN_WEBTOOL")
        pjsk_tw_auth = env("PJSK_TW_AUTH_DATA")
        time_a = time.time()
        if act == "geteventranking" and data != None:
            try:
                pjsk = SekaiP("", pjsk_tw_token, authData=pjsk_tw_auth)
            except Exception:
                push2Discord("PJSK 後端", str(traceback.format_exc()))
            trks = []
            i = 1
            noData = False
            try:
                while noData is False:
                    rks = pjsk.getEventRanking(data, i, 99)["rankings"]
                    if len(rks) > 0:
                        trks += rks
                        i += 100
                        # time.sleep(0.8)
                        break
                    else:
                        noData = True
            except Exception:
                push2Discord(
                    "PJSK API",
                    f"geteventranking ERROR: ```py\n{str(traceback.format_exc())}\n```",
                )
            return result_queue.put(
                Response(
                    response=json.dumps(trks), status=200, mimetype="application/json"
                )
            )
        elif act == "geteventranking-v2" and data is not None:
            try:
                pjsk = SekaiP("", pjsk_tw_token, authData=pjsk_tw_auth)
            except Exception:
                push2Discord("PJSK 後端", str(traceback.format_exc()))
            rks = pjsk.getEventRanking(data, 1, 99)
            return result_queue.put(
                Response(
                    response=json.dumps(rks), status=200, mimetype="application/json"
                )
            )
        elif act == "geteventranking-border" and data is not None and data2 is not None:
            pjsk = SekaiP("", pjsk_tw_getdata_token, authData=pjsk_tw_getdata_auth)
            rks = pjsk.getEventRankingBorder(data, 100, 99, rType=data2)
            return result_queue.put(
                Response(
                    response=json.dumps(rks), status=200, mimetype="application/json"
                )
            )
        else:
            try:
                if act == "version":
                    pjsk = SekaiP(
                        "", pjsk_tw_getdata_token, authData=pjsk_tw_getdata_auth
                    )
                    baseSystem = {
                        "systemProfile": "production",
                        "appVersion": "1.13.1",
                        "multiPlayVersion": "miku",
                        "dataVersion": "1.13.2.9",
                        "assetVersion": "1.13.1",
                        "appHash": "",
                        "assetHash": "",
                        "appVersionStatus": "available",
                    }
                    if pjsk.server.userSettings is not None:
                        baseSystem["appVersion"] = pjsk.server.userSettings[
                            "appVersion"
                        ]
                        baseSystem["dataVersion"] = pjsk.server.userSettings[
                            "dataVersion"
                        ]
                        baseSystem["assetVersion"] = pjsk.server.userSettings[
                            "assetVersion"
                        ]
                    return result_queue.put(
                        Response(
                            response=json.dumps(baseSystem),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif act == "master":
                    pjsk = SekaiP(
                        "", pjsk_tw_getdata_token, authData=pjsk_tw_getdata_auth
                    )
                    master = json.dumps(pjsk.getMasterData())
                    fileName = os.path.join(project_root, "db", "pjsk", f"master.json")
                    file_put_contents(fileName, master)
                    return result_queue.put(
                        Response(
                            response=master, status=200, mimetype="application/json"
                        )
                    )
                elif act == "player" and data is not None:
                    pjsk = SekaiP(
                        "", pjsk_tw_getdata_token, authData=pjsk_tw_getdata_auth
                    )
                    try:
                        return result_queue.put(
                            Response(
                                response=json.dumps(pjsk.getUserProfile(data)),
                                status=200,
                                mimetype="application/json",
                            )
                        )
                    except Exception:
                        return result_queue.put(
                            Response(
                                response="{}", status=404, mimetype="application/json"
                            )
                        )
                elif act == "support-event" and data != None:
                    pjsk = SekaiP(
                        "", pjsk_tw_getdata_token, authData=pjsk_tw_getdata_auth
                    )
                    return result_queue.put(
                        Response(
                            response=json.dumps(pjsk.getUserSupportEventProgress(data)),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif act == "rank-match-season" and data != None and data2 != None:
                    pjsk = SekaiP(
                        "", pjsk_tw_getdata_token, authData=pjsk_tw_getdata_auth
                    )
                    return result_queue.put(
                        Response(
                            response=json.dumps(
                                pjsk.getRankMatchSeasonRanking(data, data2)
                            ),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif act == "information":
                    pjsk = SekaiP(
                        "", pjsk_tw_getdata_token, authData=pjsk_tw_getdata_auth
                    )
                    return result_queue.put(
                        Response(
                            response=json.dumps(pjsk.getInformation()),
                            status=200,
                            mimetype="application/json",
                        )
                    )
                elif act == "asset":
                    cl = SekaiP("", "", noLogin=True)
                    assetbundleName = request.args.get("assetbundleName")
                    asset, assetData = cl.getAssetBundleRealtime(assetbundleName)
                    return result_queue.put(
                        Response(
                            response=asset,
                            status=200,
                            mimetype="application/octet-stream",
                        )
                    )
                elif act == "assetinfo":
                    cl = SekaiP("", "", noLogin=True)
                    info = cl.getAssetBundleInfo(1, "2.6.0")
                    return result_queue.put(
                        Response(
                            response=json.dumps(info),
                            status=200,
                            mimetype="application/json",
                        )
                    )
            except Exception:
                push2Discord("PJSK 後端(getdata)", str(traceback.format_exc()))
        return result_queue.put(Response(response=region, status=200))
    except Exception:
        push2Discord(
            "GetPjskAPIBackend", f"ERROR: ```py\n{str(traceback.format_exc())}\n```"
        )
        return result_queue.put(Response(response="", status=500))


@cache.memoize(timeout=30)
def GetPjskImageBackend(
    result_queue, imageType, imageId, exData="", exData2="", exData3=""
):
    try:
        if imageType == "font":
            filepath = os.path.join(project_root, "./db/pjsk/_/Font/")
            fileName = f"./{str(imageId).lower()}.ttf"
            fileName_otf = f"./{str(imageId).lower()}.otf"
            if is_file_exists(os.path.join(filepath, fileName)):
                reply = file_get_contents(os.path.join(filepath, fileName), "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="application/x-font-ttf",
                        headers={
                            "cache-control": "max-age=31536000",
                            "Access-Control-Allow-Origin": "*",
                        },
                    )
                )
            elif is_file_exists(os.path.join(filepath, fileName_otf)):
                reply = file_get_contents(os.path.join(filepath, fileName_otf), "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="application/x-font-opentype",
                        headers={
                            "cache-control": "max-age=31536000",
                            "Access-Control-Allow-Origin": "*",
                        },
                    )
                )
            else:
                return result_queue.put(
                    Response(response="FONT NOT FOUND: error-0 ", status=404)
                )
        elif imageType == "alice_story_gateway":
            # actionset/group24/as_ev_ensta_005
            if imageId not in ["actionset", "scenario"]:
                return result_queue.put(
                    Response(
                        response="Server ret code is 502, expected 200.",
                        status=502,
                        headers={"cache-control": "max-age=300"},
                    )
                )
            assetbundleName = f"{imageId}/{exData}"
            filepath = os.path.join(
                project_root,
                "db",
                "pjsk",
                "assets",
                "sekai",
                "assetbundle",
                "resources",
                "startapp",
                assetbundleName,
                exData2,
            )
            if exData3 != "":
                assetbundleName += f"/{exData2}"
                filepath = os.path.join(filepath, exData3)
            filepath = f"{filepath}.json"
            if is_file_exists(filepath):
                reply = file_get_contents(filepath, "r")
                return result_queue.put(
                    Response(response=reply, mimetype="application/json")
                )
            with sekai_lock:
                cl = SekaiP("", "", noLogin=True)
                asset, assetData = cl.getAssetBundleRealtime(assetbundleName)
                if asset is not None:
                    assets = decode_by_unity(
                        asset, "db", "pjsk", "2022.3.21f1", ["MonoBehaviour"]
                    )
                    if assets is not None and len(assets) > 0:
                        if is_file_exists(filepath):
                            reply = file_get_contents(filepath, "r")
                            return result_queue.put(
                                Response(response=reply, mimetype="application/json")
                            )
                        else:
                            return result_queue.put(
                                Response(
                                    response=f"IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-2, {filepath}",
                                    status=400,
                                    headers={"cache-control": "max-age=300"},
                                )
                            )
                    else:
                        return result_queue.put(
                            Response(
                                response=f"IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-1, {filepath}",
                                status=503,
                                headers={"cache-control": "max-age=300"},
                            )
                        )
            return result_queue.put(
                Response(
                    response="Server retcode is 404, expected 200.",
                    status=404,
                    headers={"cache-control": "max-age=300"},
                )
            )
        elif imageType == "alice_spine_gateway":
            if imageId != "area_sd":
                return result_queue.put(
                    Response(
                        response="Server ret code is 502, expected 200.",
                        status=502,
                        headers={"cache-control": "max-age=300"},
                    )
                )
            file_dir = os.path.join(project_root, "db", "pjsk_spine", imageId, exData)
            if not exData2.startswith("v2_"):
                exData2 = f"v2_{exData2}"
            file_path = os.path.join(file_dir, f"{exData2}.webp")
            if is_file_exists(file_path):
                reply = file_get_contents(file_path, "rb")
                return result_queue.put(Response(response=reply, mimetype="image/webp"))
            if folder_exists_and_not_empty(file_dir):
                return Response(status=423)
            else:
                url = f"http://php:8000/gw_dev/request_for_spine_gateway?asset_name={imageId}/{exData}"
                requests.get(url)
            return result_queue.put(
                Response(
                    response="Server retcode is 404, expected 200.",
                    status=404,
                    headers={"cache-control": "max-age=300"},
                )
            )
        elif imageType == "profile":
            if imageId == "issue":
                d = request.args.get("d")
                d = json.loads(d)

                a = loop.run_until_complete(
                    issue_profile_image.draw_profile_pjsk(d, True)
                )
                IsDebug = d.get("debug", False)
                fn, img = a
                img_bytes = dump_pil2bytes(img, "webp", quality=100)
                fileName = os.path.join(
                    project_root, "api", "utils", ".temp", f"{fn}.png"
                )
                if not IsDebug:
                    file_put_contents(fileName, img_bytes)
                return result_queue.put(
                    Response(
                        response=json.dumps({"status": fn, "data": fn}),
                        status=200,
                        mimetype="application/json",
                    )
                )
                return result_queue.put(
                    Response(
                        response=json.dumps({"status": None, "data": d}),
                        status=400,
                        mimetype="application/json",
                    )
                )
            else:
                fileName = os.path.join(
                    project_root, "api", "utils", ".temp", f"{imageId}.png"
                )
                if is_file_exists(fileName):
                    reply = file_get_contents(fileName, "rb")
                    return result_queue.put(
                        Response(response=reply, mimetype="image/png")
                    )
            return result_queue.put(
                Response(response="IMAGE NOT FOUND: error-5 ", status=404)
            )
        elif imageType == "_":
            filepath = os.path.join(
                project_root, "./db/pjsk/%s/" % (str(imageType).lower())
            )
            fileName = f"./{str(imageId).lower()}.png"
            fileName_webp = f"./{str(imageId).lower()}.webp"
            if exData != "":
                filepath = os.path.join(
                    project_root,
                    "./db/pjsk/%s/%s/" % (str(imageType).lower(), str(imageId).lower()),
                )
                fileName = f"./{str(exData).lower()}.png"
                fileName_webp = f"./{str(exData).lower()}.webp"
                if imageId == "contests":
                    filepath = os.path.join(project_root, "db", "pjsk", "contests")
            if is_file_exists(os.path.join(filepath, fileName_webp)):
                reply = file_get_contents(os.path.join(filepath, fileName_webp), "rb")
                return result_queue.put(
                    Response(
                        response=reply,
                        mimetype="image/webp",
                        headers={
                            "cache-control": "max-age=31536000",
                            "Access-Control-Allow-Origin": "*",
                        },
                    )
                )
            if is_file_exists(os.path.join(filepath, fileName)):
                reply = file_get_contents(os.path.join(filepath, fileName), "rb")
                with io.BytesIO(reply) as byte_stream:
                    im = Image.open(byte_stream)
                    with io.BytesIO() as output_stream:
                        im.save(output_stream, "webp")
                        output_stream.seek(0)
                        file_put_contents(
                            os.path.join(filepath, fileName_webp),
                            output_stream.getvalue(),
                        )
                        remove_file(os.path.join(filepath, fileName))
                        reply = file_get_contents(
                            os.path.join(filepath, fileName_webp), "rb"
                        )
                return result_queue.put(Response(response=reply, mimetype="image/webp"))
            return result_queue.put(
                Response(response="IMAGE NOT FOUND: error-5 ", status=404)
            )
        else:
            # with sekai_lock:
            if True:
                assetbundleName = imageType
                fileName = imageId
                if exData != "":
                    assetbundleName += "/" + imageId
                    fileName = exData
                if exData2 != "":
                    assetbundleName += "/" + exData
                    fileName = exData2
                if exData3 != "":
                    assetbundleName += "/" + exData2
                    fileName = exData3
                pathCache_path = os.path.join(project_root, "./db/pjsk/pathCache.json")
                pathCache = {}
                if is_file_exists(pathCache_path):
                    pathCache = json.loads(file_get_contents(pathCache_path))
                if assetbundleName in pathCache:
                    filePath = os.path.join(
                        project_root,
                        f"./db/pjsk/assets/sekai/assetbundle/resources/{pathCache[assetbundleName]}/{fileName}.png",
                    )
                    filePath_webp = os.path.join(
                        project_root,
                        f"./db/pjsk/assets/sekai/assetbundle/resources/{pathCache[assetbundleName]}/{fileName}.webp",
                    )
                    filePath_mat = os.path.join(
                        project_root,
                        f"./db/pjsk/assets/sekai/assetbundle/resources/{pathCache[assetbundleName]}/{fileName}",
                    )
                    if is_file_exists(filePath_webp):
                        reply = file_get_contents(filePath_webp, "rb")
                        return result_queue.put(
                            Response(
                                response=reply,
                                mimetype="image/webp",
                                headers={
                                    "cache-control": "max-age=31536000",
                                    "Access-Control-Allow-Origin": "*",
                                },
                            )
                        )
                    if is_file_exists(filePath):
                        reply = file_get_contents(filePath, "rb")
                        with io.BytesIO(reply) as byte_stream:
                            im = Image.open(byte_stream)
                            with io.BytesIO() as output_stream:
                                im.save(output_stream, "webp")
                                output_stream.seek(0)
                                file_put_contents(
                                    filePath_webp, output_stream.getvalue()
                                )
                                remove_file(filePath)
                                reply = file_get_contents(filePath_webp, "rb")
                        return result_queue.put(
                            Response(response=reply, mimetype="image/webp")
                        )
                    if is_file_exists(filePath_mat):
                        reply = file_get_contents(filePath_mat, "rb")
                        with io.BytesIO(reply) as byte_stream:
                            im = Image.open(byte_stream)
                            with io.BytesIO() as output_stream:
                                im.save(output_stream, "webp")
                                output_stream.seek(0)
                                file_put_contents(
                                    filePath_webp, output_stream.getvalue()
                                )
                                remove_file(filePath_mat)
                                reply = file_get_contents(filePath_webp, "rb")
                        return result_queue.put(
                            Response(response=reply, mimetype="image/webp")
                        )

                with sekai_lock:
                    cl = SekaiP("", "", noLogin=True)
                    asset, assetData = cl.getAssetBundleRealtime(assetbundleName)
                    if asset is not None:
                        basePjskAssetPath = f"base/{assetData['bundleName']}"
                        if "paths" in assetData and assetData["paths"] is not None:
                            filePath = os.path.join(
                                project_root,
                                f"./db/pjsk/assets/sekai/assetbundle/resources/{assetData['paths'][0]}/{fileName}.png",
                            )
                            filePath_mat = os.path.join(
                                project_root,
                                f"./db/pjsk/assets/sekai/assetbundle/resources/{assetData['paths'][0]}/{fileName}.mat",
                            )
                            basePjskAssetPath = assetData["paths"][0]
                        else:
                            if assetbundleName.startswith("music/jacket/jacket_s_"):
                                basePjskAssetPath = (
                                    f"startapp/{assetData['bundleName']}"
                                )
                            elif assetbundleName.startswith("honor/honor_"):
                                basePjskAssetPath = (
                                    f"StartApp/{assetData['bundleName']}"
                                )
                            elif assetbundleName.startswith("event_story/"):
                                basePjskAssetPath = (
                                    f"OnDemand/{assetData['bundleName']}"
                                )
                            elif assetbundleName.startswith("gacha/ab_gacha_"):
                                basePjskAssetPath = (
                                    f"OnDemand/{assetData['bundleName']}"
                                )
                            elif assetbundleName.startswith("rank_live/honor/common/"):
                                basePjskAssetPath = (
                                    f"StartApp/{assetData['bundleName']}"
                                )
                            elif assetbundleName.startswith("bonds_honor/character/"):
                                basePjskAssetPath = (
                                    f"StartApp/{assetData['bundleName']}/../"
                                )
                            elif assetbundleName.startswith("bonds_honor/word/"):
                                basePjskAssetPath = (
                                    f"StartApp/{assetData['bundleName']}/../"
                                )
                            elif assetbundleName.startswith(
                                "worldmap/contents/collaboration/"
                            ):
                                basePjskAssetPath = f"StartApp/" + assetData[
                                    "bundleName"
                                ].replace("contents/")
                            else:
                                if assetData["category"] is not None:
                                    basePjskAssetPath = f"{assetData['category']}/{assetData['bundleName']}"
                                else:
                                    push2Discord(
                                        "PJSK Img",
                                        f"not sure asset type: {json.dumps(assetData)}",
                                    )
                                    raise ValueError("not sure asset type")
                            filePath = os.path.join(
                                project_root,
                                f"./db/pjsk/assets/sekai/assetbundle/resources/{basePjskAssetPath}/{fileName}.png",
                            )
                            filePath_mat = os.path.join(
                                project_root,
                                f"./db/pjsk/assets/sekai/assetbundle/resources/{basePjskAssetPath}/{fileName}.mat",
                            )
                        if True:
                            pathCache = json.loads(file_get_contents(pathCache_path))
                            if is_file_exists(filePath):
                                del asset
                                del assetData
                                pathCache[assetbundleName] = basePjskAssetPath
                                file_put_contents(pathCache_path, json.dumps(pathCache))
                                reply = file_get_contents(filePath, "rb")
                                resp = Response(response=reply, mimetype="image/png")
                                resp.headers["Access-Control-Allow-Origin"] = "*"
                                result_queue.put(resp)
                                return
                            if is_file_exists(filePath_mat):
                                pathCache[assetbundleName] = basePjskAssetPath
                                file_put_contents(pathCache_path, json.dumps(pathCache))
                                reply = file_get_contents(filePath_mat, "rb")
                                result_queue.put(
                                    Response(response=reply, mimetype="image/png")
                                )
                                return
                        check = decode_by_unity(asset, "db", "pjsk", "2022.3.21f1")
                        del asset
                        del assetData
                        gc.collect()
                        if check is not None and len(check) > 0:
                            if is_file_exists(filePath):
                                reply = file_get_contents(filePath, "rb")
                                result_queue.put(
                                    Response(response=reply, mimetype="image/png")
                                )
                                return
                            else:
                                result_queue.put(
                                    Response(
                                        response=f"IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-2, {filePath}",
                                        status=400,
                                    )
                                )
                                return
                        else:
                            result_queue.put(
                                Response(
                                    response=f"IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-1, {filePath}",
                                    status=503,
                                )
                            )
                            return
                    else:
                        result_queue.put(
                            Response(
                                response="IMAGE NOT FOUND: error-0: " + assetbundleName,
                                status=404,
                            )
                        )
                        return
    except Exception:
        push2Discord(
            "GetPjskImageBackend",
            f"ERROR: ```py\n{str(traceback.format_exc())}\n```",
        )
        return result_queue.put(
            Response(response="IMAGE NOT FOUND: error-20", status=500)
        )


@cache.memoize(timeout=30)
def GetPjskImageBackendSpec(
    assetbundleName, fileName, pathCache_path, pathCache, result_queue
):
    try:
        cl = SekaiP("", "", noLogin=True)
        asset, assetData = cl.getAssetBundleRealtime(assetbundleName)
        if asset is not None:
            basePjskAssetPath = f"base/{assetData['bundleName']}"
            if assetData["paths"] is not None:
                filePath = os.path.join(
                    project_root,
                    f"./db/pjsk/assets/sekai/assetbundle/resources/{assetData['paths'][0]}/{fileName}.png",
                )
                filePath_mat = os.path.join(
                    project_root,
                    f"./db/pjsk/assets/sekai/assetbundle/resources/{assetData['paths'][0]}/{fileName}.mat",
                )
                basePjskAssetPath = assetData["paths"][0]
            else:
                if assetbundleName.startswith("music/jacket/jacket_s_"):
                    basePjskAssetPath = f"startapp/{assetData['bundleName']}"
                elif assetbundleName.startswith("honor/honor_"):
                    basePjskAssetPath = f"StartApp/{assetData['bundleName']}"
                elif assetbundleName.startswith("event_story/"):
                    basePjskAssetPath = f"OnDemand/{assetData['bundleName']}"
                elif assetbundleName.startswith("gacha/ab_gacha_"):
                    basePjskAssetPath = f"OnDemand/{assetData['bundleName']}"
                elif assetbundleName.startswith("rank_live/honor/common/"):
                    basePjskAssetPath = f"StartApp/{assetData['bundleName']}"
                elif assetbundleName.startswith("bonds_honor/character/"):
                    basePjskAssetPath = f"StartApp/{assetData['bundleName']}/../"
                elif assetbundleName.startswith("bonds_honor/word/"):
                    basePjskAssetPath = f"StartApp/{assetData['bundleName']}/../"
                else:
                    if assetData["category"] is not None:
                        basePjskAssetPath = (
                            f"{assetData['category']}/{assetData['bundleName']}"
                        )
                    else:
                        push2Discord(
                            "PJSK Img",
                            f"not sure asset type: {json.dumps(assetData)}",
                        )
                        raise ValueError("not sure asset type")
                filePath = os.path.join(
                    project_root,
                    f"./db/pjsk/assets/sekai/assetbundle/resources/{basePjskAssetPath}/{fileName}.png",
                )
                filePath_mat = os.path.join(
                    project_root,
                    f"./db/pjsk/assets/sekai/assetbundle/resources/{basePjskAssetPath}/{fileName}.mat",
                )
            with sekai_lock:
                pathCache = json.loads(file_get_contents(pathCache_path))
                if is_file_exists(filePath):
                    del asset
                    del assetData
                    pathCache[assetbundleName] = basePjskAssetPath
                    file_put_contents(pathCache_path, json.dumps(pathCache))
                    reply = file_get_contents(filePath, "rb")
                    resp = Response(response=reply, mimetype="image/png")
                    resp.headers["Access-Control-Allow-Origin"] = "*"
                    result_queue.put(resp)
                    return
                if is_file_exists(filePath_mat):
                    pathCache[assetbundleName] = basePjskAssetPath
                    file_put_contents(pathCache_path, json.dumps(pathCache))
                    reply = file_get_contents(filePath_mat, "rb")
                    result_queue.put(Response(response=reply, mimetype="image/png"))
                    return
            check = decode_by_unity(asset, "db", "pjsk")
            if check is not None:
                if is_file_exists(filePath):
                    reply = file_get_contents(filePath, "rb")
                    result_queue.put(Response(response=reply, mimetype="image/png"))
                    return
                else:
                    result_queue.put(
                        Response(
                            response=f"IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-2, {filePath}",
                            status=400,
                        )
                    )
                    return
            else:
                result_queue.put(
                    Response(
                        response=f"IMAGE FOUND, BUT HAVE ERROR...PLZ REPORT TO FACEBOOK: error-1, {filePath}",
                        status=503,
                    )
                )
                return
        else:
            result_queue.put(
                Response(
                    response="IMAGE NOT FOUND: error-0: " + assetbundleName, status=404
                )
            )
            return
    except Exception:
        push2Discord(
            "GetPjskImageBackend",
            f"ERROR: ```py\n{str(traceback.format_exc())}\n```",
        )
        result_queue.put(
            Response(
                response="IMAGE NOT FOUND: error-20: " + assetbundleName, status=500
            )
        )


@app.errorhandler(404)
def not_found(error):
    return Response(response="404 Not Found.", status=404)


@app.errorhandler(500)
def Ierror(error):
    push2Discord("Python Flask", f"Ierror: ```py\n{str(traceback.format_exc())}\n```")
    return Response(response="Oops", status=500)


def encrypt_string(hash_string):
    sha_signature = hashlib.sha256(hash_string.encode()).hexdigest()
    return sha_signature


def normalize_s3_path(pp):
    parts = Path(pp).as_posix().split("/")
    resolved_parts = []
    for part in parts:
        if part == "..":
            if resolved_parts:
                resolved_parts.pop()
        elif part and part != ".":
            resolved_parts.append(part)
    normalized_path = "/".join(resolved_parts).lstrip("/").lower()
    return normalized_path


def remove_file(file):
    try:
        object_name = normalize_s3_path(file)
        s3.delete_object(Bucket=GW_BUCKET_NAME, Key=object_name)
    except ClientError as e:
        push2Discord("PYTHON", f"S3 remover Err: {e}")


def folder_exists_and_not_empty(path: str) -> bool:
    """
    Folder should exists.
    Folder should not be empty.
    """
    try:
        object_name = normalize_s3_path(path)
        if not object_name.endswith("/"):
            object_name = object_name + "/"
        resp = s3.list_objects_v2(Bucket=GW_BUCKET_NAME, Prefix=object_name, MaxKeys=1)
        return "Contents" in resp
    except ClientError as ex:
        push2Discord("PYTHON", f"S3 folder_exists_and_not_empty: {ex.response}")


def is_file_exists(file):
    try:
        object_name = normalize_s3_path(file)
        s3.head_object(Bucket=GW_BUCKET_NAME, Key=object_name)
        return True
    except ClientError as e:
        if e.response["Error"]["Code"] == "404":
            return False
        push2Discord("PYTHON", f"S3 File check Failed: {e}")
        raise


def file_get_contents(file, type="r"):
    try:
        object_name = normalize_s3_path(file)
        r = s3.get_object(Bucket=GW_BUCKET_NAME, Key=object_name)["Body"].read()
        if type == "r":
            return r.decode()
        return r
    except ClientError as ex:
        push2Discord("PYTHON", f"S3 NoSuchKey: {ex.response}")


def file_put_contents(file, data):
    return file_put_contents_s3(file, data)

    directory = os.path.dirname(file)
    if not os.path.exists(directory):
        os.makedirs(directory)
    with write_lock:
        if type(data) == bytes:
            with open(file, "wb") as f:
                f.write(data)
        else:
            with open(file, "w") as f:
                f.write(str(data))


def file_put_contentsV2(filePath, fileName, data):
    savePath = os.path.join(
        os.path.dirname(os.path.realpath(__file__)), filePath, fileName
    )
    return file_put_contents_s3(savePath, data)

    if not os.path.exists(savePath):
        os.makedirs(savePath)
    if type(data) == bytes:
        with open(savePath + f"{fileName}", "wb") as f:
            f.write(data)
    else:
        with open(savePath + f"{fileName}", "w") as f:
            f.write(str(data))


def file_put_contents_s3(file, data):
    try:
        object_name = normalize_s3_path(file)
        # push2Discord('PYTHON', f'S3 Saved: {object_name}')
        if type(data) == bytes:
            # Upload binary data
            s3.put_object(Bucket=GW_BUCKET_NAME, Key=object_name, Body=data)
        else:
            # Upload string data
            s3.put_object(Bucket=GW_BUCKET_NAME, Key=object_name, Body=data)
        # print(f"File uploaded to {bucket_name}/{s3_path}")
    except Exception as e:
        push2Discord("PYTHON", f"S3 Saver Err: {e}")


def push2Discord(
    name,
    text,
    webhookurl=env("GW_DISCORD_BACKEND_URL"),
):
    if len(text) > 1800:
        text = text[:1800]
    payloads = {"content": text, "username": name}
    r = requests.post(
        webhookurl,
        data=json.dumps(payloads),
        headers={"Content-type": "application/json"},
    )
    if r.status_code != 200:
        print(r.text)


def dump_pil2bytes(img, format="PNG", **kwargs):
    with io.BytesIO() as byte_stream:
        img.save(byte_stream, format=format, **kwargs)
        image_bytes = byte_stream.getvalue()
    return image_bytes


def decode_by_unity(
    data,
    db_key,
    db_name,
    version="2020.3.21f1",
    out_types=["Texture2D", "Sprite"],
    put_file=True,
):
    UnityPy.config.FALLBACK_UNITY_VERSION = version
    env = UnityPy.load(data)
    res = {}

    for fn, f in env.files.items():
        for fn2, f2 in f.files.items():
            if isinstance(f2, File):
                for cont, obj in f2.container.items():
                    if obj.type.name not in out_types:
                        continue
                    if obj.type.name in ["Texture2D", "Sprite"]:
                        data = obj.read()

                        full_path = cont
                        img = data.image

                        with io.BytesIO() as byte_stream:
                            img.save(byte_stream, format="PNG")
                            image_bytes = byte_stream.getvalue()

                        save_path = os.path.join(
                            project_root, db_key, db_name, full_path
                        )
                        if obj.type.name == "Sprite":
                            file_name = os.path.basename(save_path)
                            dir_path = os.path.dirname(save_path)
                            save_path = os.path.join(dir_path, "s_" + file_name)
                        if put_file:
                            file_put_contents(save_path, image_bytes)
                        res[save_path] = image_bytes
                    elif obj.type.name == "TextAsset":
                        data = obj.read()

                        full_path = cont
                        save_path = os.path.join(
                            project_root, db_key, db_name, full_path
                        )
                        file_name = os.path.basename(save_path)
                        dir_path = os.path.dirname(save_path)

                        save_path = os.path.join(dir_path, data.m_Name)
                        if put_file:
                            file_put_contents(save_path, image_bytes)

                        res[save_path] = data.m_Script
                    elif obj.type.name == "MonoBehaviour":
                        full_path = cont
                        save_path = os.path.join(
                            project_root, db_key, db_name, full_path
                        )
                        file_name = os.path.basename(save_path)
                        dir_path = os.path.dirname(save_path)

                        tree = obj.read_typetree()
                        save_path = os.path.join(dir_path, f"{tree['m_Name']}.json")
                        data = json.dumps(tree, ensure_ascii=False)
                        if put_file:
                            file_put_contents(save_path, data)

                        res[save_path] = data
    return res


if __name__ == "__main__":
    app.run(host="0.0.0.0", use_reloader=False)
