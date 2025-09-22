import { CommentableMetaJson } from "../comment-json";
import { CommentExtendedJson } from "./comment-extended-json";

export interface PrskUserProfileData {
    id: string;
    display_name: string;
    picture: string;
    url: string;
}

export interface CommentBundleJson {
    comments: CommentExtendedJson[];
    has_more: boolean;
    has_more_id: number;
    included_comments: CommentExtendedJson[];
    pinned_comments: CommentExtendedJson[];
    users: PrskUserProfileData[];
    sort: string;
    cursor: {
        created_at: Date;
        id: number
    };
    top_level_count: number;
    total: number;
    commentable_meta: CommentableMetaJson
    me: string
}