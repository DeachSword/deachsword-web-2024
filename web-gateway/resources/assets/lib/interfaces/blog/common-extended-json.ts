import { PostInfoJson } from "./post-info-json";

interface CommonExtendedJson {
    common: BlogExtCommon;
    i18n: { [key: string]: string };
    end_point: { [key: string]: string };
    post_info?: PostInfoJson | null;
}

export { CommonExtendedJson }