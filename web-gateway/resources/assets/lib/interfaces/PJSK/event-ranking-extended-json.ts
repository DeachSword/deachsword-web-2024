import { CommentBundleJson } from "./comment-bundle-json";
import { CommonExtendedJson } from "./common-extended-json";

interface EventRankingExtendedJson extends CommonExtendedJson {
    cmts: CommentBundleJson
}

export { EventRankingExtendedJson }