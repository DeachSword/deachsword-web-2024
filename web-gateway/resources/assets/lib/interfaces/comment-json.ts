export interface CommentJson {
    id: number;
    user_id: number;
    parent_id: number|null;
    commentable_type: string;
    commentable_id: number;
    message: string;
    created_date: string;
    deleted_date: string | null;
    edited_date: string | null;
    pinned: boolean;
    replies_count: number;
}

export interface CommentableMetaJson {
    id?: number;
    type?: string;
    url?: string;
    title: string;
    owner_title?: string;
    owner_id?: number;
}
