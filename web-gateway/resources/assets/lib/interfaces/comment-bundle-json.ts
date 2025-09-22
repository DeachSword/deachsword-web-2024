import { CommentJson, CommentableMetaJson } from "./comment-json";

export interface UserProfileData {
    id: number;
    display_name: string;
    picture: string;
    url: string;
}

export interface CommentBundleJson {
    commentable_meta: CommentableMetaJson;
    comments: CommentJson[];
    has_more: boolean;
    has_more_id: number;
    included_comments: CommentJson[];
    pinned_comments: CommentJson[];
    users: UserProfileData[];
    sort: string;
    cursor: {
        created_at: Date;
        id: number
    };
    top_level_count: number;
    total: number;
}