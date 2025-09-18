import asyncio
import operator
import os
import platform
from random import random
import string
import textwrap
import aiohttp
import hashlib

from PIL import (
    Image,
    ImageDraw,
    ImageFont,
    ImageColor,
    ImageOps,
    ImageFilter,
    ImageSequence,
)

font_thin_file = os.path.join(os.path.dirname(__file__), "fonts", "Uni_Sans_Thin.ttf")
font_heavy_file = os.path.join(
    os.path.dirname(__file__), "fonts", "FOT-RodinNTLGPro-DB.ttf"
)
font_file = os.path.join(
    os.path.dirname(__file__), "fonts", "SourceSansPro-Regular.ttf"
)
font_bold_file = os.path.join(
    os.path.dirname(__file__), "fonts", "FOT-PopHappinessStd-EB.ttf"
)
font_cjk_file = os.path.join(os.path.dirname(__file__), "fonts", "YasashisaAntique.ttf")
font_unicode_file = os.path.join(os.path.dirname(__file__), "fonts", "unicode.ttf")

default_avatar_url = "http://i.imgur.com/XPDO9VH.jpg"
default_profile_bg_url = "http://i.imgur.com/8T1FUP5.jpg"
default_rank_bg_url = "http://i.imgur.com/SorwIrc.jpg"


def _is_cjk(character):
    # from https://stackoverflow.com/questions/30069846/how-to-find-out-chinese-or-japanese-character-in-a-string-in-python
    ranges = [
        {"from": ord("\u3300"), "to": ord("\u33ff")},  # compatibility ideographs
        {"from": ord("\ufe30"), "to": ord("\ufe4f")},  # compatibility ideographs
        {"from": ord("\uf900"), "to": ord("\ufaff")},  # compatibility ideographs
        {
            "from": ord("\U0002f800"),
            "to": ord("\U0002fa1f"),
        },  # compatibility ideographs
        {"from": ord("\u30a0"), "to": ord("\u30ff")},  # Japanese Kana
        {"from": ord("\u2e80"), "to": ord("\u2eff")},  # cjk radicals supplement
        {"from": ord("\u4e00"), "to": ord("\u9fff")},
        {"from": ord("\u3400"), "to": ord("\u4dbf")},
        {"from": ord("\U00020000"), "to": ord("\U0002a6df")},
        {"from": ord("\U0002a700"), "to": ord("\U0002b73f")},
        {"from": ord("\U0002b740"), "to": ord("\U0002b81f")},
        {
            "from": ord("\U0002b820"),
            "to": ord("\U0002ceaf"),
        },  # included as of Unicode 8.0
    ]

    return any([range["from"] <= ord(character) <= range["to"] for range in ranges])


def _truncate_text(text, max_length):
    if len(text) > max_length:
        if text.strip("$").isdigit():
            text = int(text.strip("$"))
            return "${:.2E}".format(text)
        return text[: max_length - 3] + "..."
    return text


def _contrast(bg_color, color1, color2):
    color1_ratio = _contrast_ratio(bg_color, color1)
    color2_ratio = _contrast_ratio(bg_color, color2)
    if color1_ratio >= color2_ratio:
        return color1
    else:
        return color2


def _luminance(color):
    # convert to greyscale
    luminance = float((0.2126 * color[0]) + (0.7152 * color[1]) + (0.0722 * color[2]))
    return luminance


def _contrast_ratio(bgcolor, foreground):
    f_lum = float(_luminance(foreground) + 0.05)
    bg_lum = float(_luminance(bgcolor) + 0.05)

    if bg_lum > f_lum:
        return bg_lum / f_lum
    else:
        return f_lum / bg_lum


def _center(start, end, text, font):
    dist = end - start
    width = font.getsize(text)[0]
    start_pos = start + ((dist - width) / 2)
    return int(start_pos)


def _add_corners(im, rad, multiplier=4):
    raw_length = rad * 2 * multiplier
    circle = Image.new("L", (raw_length, raw_length), 0)
    draw = ImageDraw.Draw(circle)
    draw.ellipse((0, 0, raw_length, raw_length), fill=255)
    circle = circle.resize((rad * 2, rad * 2), Image.ANTIALIAS)

    alpha = Image.new("L", im.size, 255)
    w, h = im.size
    alpha.paste(circle.crop((0, 0, rad, rad)), (0, 0))
    alpha.paste(circle.crop((0, rad, rad, rad * 2)), (0, h - rad))
    alpha.paste(circle.crop((rad, 0, rad * 2, rad)), (w - rad, 0))
    alpha.paste(circle.crop((rad, rad, rad * 2, rad * 2)), (w - rad, h - rad))
    im.putalpha(alpha)
    return im


async def draw_profile_pjsk(profile_setting, ret_img=False):
    Name = profile_setting.get("name", ["未知玩家"])  # 熱茶♡ 椎名真昼推し
    UserId = profile_setting.get("userId", ["-"])
    Level = profile_setting.get("level", ["-"])
    Rank = profile_setting.get("rank", ["-"])
    Pic = profile_setting.get("pic")
    Cover = profile_setting.get("cover")
    IsDebug = profile_setting.get("debug", False)

    name_size = 30
    long_name = False
    if len(Name) >= 12:
        name_size = 22
        long_name = True
    name_fnt = ImageFont.truetype(font_heavy_file, name_size)
    name_u_fnt = ImageFont.truetype(font_heavy_file, name_size)
    name_cjk_fnt = ImageFont.truetype(font_heavy_file, 30)
    title_fnt = ImageFont.truetype(font_heavy_file, 22)
    title_u_fnt = ImageFont.truetype(font_unicode_file, 23)
    title_cjk_fnt = ImageFont.truetype(font_cjk_file, 22)
    rep_fnt = ImageFont.truetype(font_heavy_file, 26)
    rep_u_fnt = ImageFont.truetype(font_unicode_file, 30)
    label_fnt = ImageFont.truetype(font_bold_file, 18)
    symbol_u_fnt = ImageFont.truetype(font_unicode_file, 15)
    large_fnt = ImageFont.truetype(font_thin_file, 33)

    def _write_unicode(text, init_x, y, font, unicode_font, fill, cjk_font=None):
        write_pos = init_x
        if not cjk_font:
            cjk_font = unicode_font
        for char in text:
            if _is_cjk(char):
                draw.text((write_pos, y), char, font=cjk_font, fill=fill)
                write_pos += cjk_font.getsize(char)[0]
            elif (
                char.isalnum()
                or char in string.punctuation
                or char in string.whitespace
            ):
                draw.text((write_pos, y), char, font=font, fill=fill)
                write_pos += font.getsize(char)[0]
            else:
                draw.text(
                    (write_pos, y), "{}".format(char), font=unicode_font, fill=fill
                )
                write_pos += unicode_font.getsize(char)[0]

    # COLORS
    white_color = (240, 240, 240, 255)
    light_color = (160, 160, 160, 255)
    rep_fill = (92, 130, 203, 230)
    info_fill = (30, 30, 30, 220)
    info_fill_tx = (info_fill[0], info_fill[1], info_fill[2], 150)

    # create image objects
    bg_image = Image
    profile_image = Image

    # get images
    base_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), ".temp"))

    profile_url = Pic
    profile_path = os.path.join(
        base_dir,
        "{}_temp_profile_profile.png".format(UserId),
    )
    if profile_url:
        profile_url = profile_url
        async with aiohttp.ClientSession() as session:
            try:
                async with session.get(profile_url) as r:
                    image = await r.content.read()
            except:
                async with session.get(default_avatar_url) as r:
                    image = await r.content.read()
            with open(profile_path, "wb") as f:
                f.write(image)
            profile_image = Image.open(profile_path).convert("RGBA")
    else:
        async with aiohttp.ClientSession() as session:
            async with session.get(default_avatar_url) as r:
                image = await r.content.read()
                with open(profile_path, "wb") as f:
                    f.write(image)
                profile_image = Image.open(profile_path).convert("RGBA")
    bg_url = Cover
    bg_path = os.path.join(base_dir, "{}_temp_profile_bg.png".format(UserId))
    if bg_url:
        bg_url = bg_url

        async with aiohttp.ClientSession() as session:
            try:
                async with session.get(bg_url) as r:
                    image = await r.content.read()
            except:
                async with session.get(default_avatar_url) as r:
                    image = await r.content.read()
            with open(bg_path, "wb") as f:
                f.write(image)
            bg_image = Image.open(bg_path).convert("RGBA")
    else:
        async with aiohttp.ClientSession() as session:
            async with session.get(default_avatar_url) as r:
                image = await r.content.read()
                with open(bg_path, "wb") as f:
                    f.write(image)
                bg_image = Image.open(bg_path).convert("RGBA")

    # set canvas
    bg_color = (255, 255, 255, 0)
    result = Image.new("RGBA", (640, 390), bg_color)
    process = Image.new("RGBA", (640, 390), bg_color)

    # draw
    draw = ImageDraw.Draw(process)

    # draw filter
    draw.rectangle([(0, 0), (640, 340)], fill=(0, 0, 0, 10))

    # draw transparent overlay
    vert_pos = 305
    left_pos = 0
    right_pos = 340
    title_height = 30
    gap = 3

    draw.rectangle([(0, 134), (640, 325)], fill=info_fill_tx)  # general content

    # draw circle mask
    multiplier = 4
    lvl_circle_dia = 116
    circle_left = 14
    circle_top = 48
    raw_length = lvl_circle_dia * multiplier
    mask = Image.new("L", (raw_length, raw_length), 0)  # mask ---------------

    draw_thumb = ImageDraw.Draw(mask)
    draw_thumb.ellipse((0, 0) + (raw_length, raw_length), fill=255, outline=0)

    # border
    lvl_circle = Image.new("RGBA", (raw_length, raw_length))
    draw_lvl_circle = ImageDraw.Draw(lvl_circle)
    draw_lvl_circle.ellipse(
        [0, 0, raw_length, raw_length],
        fill=(255, 255, 255, 255),
        outline=(255, 255, 255, 250),
    )
    # put border
    lvl_circle = lvl_circle.resize((lvl_circle_dia, lvl_circle_dia), Image.ANTIALIAS)
    lvl_bar_mask = mask.resize((lvl_circle_dia, lvl_circle_dia), Image.ANTIALIAS)
    process.paste(lvl_circle, (circle_left, circle_top), lvl_bar_mask)

    # put in profile picture
    total_gap = 6
    border = int(total_gap / 2)
    profile_size = lvl_circle_dia - total_gap
    raw_length = profile_size * multiplier
    output = ImageOps.fit(profile_image, (raw_length, raw_length), centering=(0.5, 0.5))
    output = output.resize((profile_size, profile_size), Image.ANTIALIAS)
    mask = mask.resize((profile_size, profile_size), Image.ANTIALIAS)
    profile_image = profile_image.resize((profile_size, profile_size), Image.ANTIALIAS)
    process.paste(profile_image, (circle_left + border, circle_top + border), mask)

    # write label text
    white_color = (240, 240, 240, 255)
    light_color = (160, 160, 160, 255)
    dark_color = (35, 35, 35, 255)

    head_align = 140
    name_v_align = 142
    if long_name:
        name_v_align += 3
    # determine info text color
    info_text_color = _contrast(info_fill, white_color, dark_color)
    _write_unicode(
        _truncate_text(Name, 30).upper(),
        head_align,
        name_v_align,
        name_fnt,
        name_u_fnt,
        info_text_color,
        cjk_font=name_cjk_fnt,
    )  # NAME

    UID = f"UID {UserId}"
    draw.text(
        (_center(410, 640, UID, label_fnt), 280),
        UID,
        font=label_fnt,
        fill=info_text_color,
    )  # UID

    draw.rectangle(
        [(0, 324), (640, 390)], fill=(info_fill[0], info_fill[1], info_fill[2], 255)
    )  # box

    rep_text = "{}".format("REP")

    lvl_left = 100
    label_align = 362  # vertical
    draw.text(
        (_center(0, 100, "RANK", label_fnt), label_align),
        "RANK",
        font=label_fnt,
        fill=info_text_color,
    )  # Rank
    draw.text(
        (_center(100, 200, "LEVEL", label_fnt), label_align),
        "LEVEL",
        font=label_fnt,
        fill=info_text_color,
    )  # Exp
    draw.text(
        (_center(200, 640, "譜面進度", label_fnt), label_align),
        "譜面進度",
        font=label_fnt,
        fill=info_text_color,
    )  # Credits

    if "linux" in platform.system().lower():
        global_symbol = "\U0001f30e "
        fine_adjust = 1
    else:
        global_symbol = "G."
        fine_adjust = 0

    # userinfo
    global_rank = "#{}".format(Rank)
    global_level = "{}".format(Level)
    draw.text(
        (_center(0, 100, global_rank, large_fnt), label_align - 27),
        global_rank,
        font=large_fnt,
        fill=info_text_color,
    )  # Rank
    draw.text(
        (_center(100, 200, global_level, large_fnt), label_align - 27),
        global_level,
        font=large_fnt,
        fill=info_text_color,
    )  # Exp
    DIFF_LINE_PX = 5
    DIFF_REGION = [200, 288, 376, 464, 552, 640]
    DIFF_COLOR = [
        (101, 220, 16),
        (51, 187, 238),
        (207, 166, 82),
        (237, 67, 101),
        (186, 51, 237),
    ]
    DIFF_APP_KEY = ["app_ez", "app_nm", "app_hr", "app_ex", "app_ma"]
    for i in range(5):
        draw.line(
            [
                (DIFF_REGION[i] + DIFF_LINE_PX, label_align),
                (DIFF_REGION[i + 1] - DIFF_LINE_PX, label_align),
            ],
            fill=DIFF_COLOR[i],
            width=1,
        )
        diff_app = profile_setting.get(DIFF_APP_KEY[i], 0)
        diff_app = f"{diff_app}%"
        draw.text(
            (
                _center(DIFF_REGION[i], DIFF_REGION[i + 1], diff_app, large_fnt),
                label_align - 27,
            ),
            diff_app,
            font=large_fnt,
            fill=info_text_color,
        )  # EZ

    filename = hashlib.md5("{}_profile.png".format(UserId).encode()).hexdigest()
    # 1255 772
    bg_width = 640
    bg_height = int((640 / 1255) * 772)
    bg_image = bg_image.resize((bg_width, bg_height), Image.ANTIALIAS)
    bg_image = bg_image.crop((0, 0, bg_width, 305))
    result.paste(bg_image, (0, 0))
    result = Image.alpha_composite(result, process)
    result = _add_corners(result, 25)
    result.save(
        os.path.join(base_dir, f"{filename}.png"),
        "webp",  # PNG
        quality=100,
    )
    if ret_img:
        return filename, result
    return filename


if __name__ == "__main__":
    asyncio.run(
        draw_profile_pjsk(
            {
                "name": "熱茶♡ 椎名真昼推し",
                "userId": "test000000000000",
                "rank": 399,
                "leader": "https://www.deachsword.com/db/pjsk/images/ab/character/member/res005_no011/card_after_training.png",
                "level": 60,
                "masterRank": 0,
                "specialTrainingStatus": "done",
                "defaultImage": "special_training",
            }
        )
    )
