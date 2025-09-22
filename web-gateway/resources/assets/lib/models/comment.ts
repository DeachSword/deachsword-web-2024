import CommentsController from 'components/comments-controller';
import { CommentJson } from 'interfaces/comment-json';
import { computed,makeObservable } from 'mobx';
import core from 'ds-core-singleton';

export type CommentSort='new'|'old'|'top';

export default class Comment {
    commentableId: number;
    commentableType: string; // TODO: type?
    createdAt: string;
    deletedAt: string|null;
    deletedById?: number|null;
    editedAt: string|null;
    id: number;
    message: string;
    parentId: number|null;
    pinned: boolean;
    repliesCount: number;
    userId: number;

    constructor(json: CommentJson,private readonly controller: CommentsController) {
        this.commentableId=json.commentable_id;
        this.commentableType=json.commentable_type;
        this.createdAt=json.created_date;
        this.deletedAt=json.deleted_date;
        this.editedAt=json.edited_date;
        this.id=json.id;
        this.message=json.message;
        this.parentId=json.parent_id;
        this.pinned=json.pinned;
        this.repliesCount=json.replies_count;
        this.userId=json.user_id;

        makeObservable(this);
    }

    @computed
    get canDelete() {
        return this.canModerate||this.isOwner;
    }

    @computed
    get canEdit() {
        return this.canModerate||(this.isOwner&&!this.isDeleted);
    }

    @computed
    get canHaveVote() {
        return !this.isDeleted;
    }

    @computed
    get canModerate() {
        return false;
    }

    @computed
    get canPin() {
        if(core.currentUser==null||(this.parentId!=null&&!this.pinned)) {
            return false;
        }

        if(core.currentUser.is_admin) {
            return true;
        }

        if(
            this.commentableType!=='beatmapset'||
            (!this.pinned&&this.controller.state.pinnedCommentIds.length>0)
        ) {
            return false;
        }

        if(this.canModerate) {
            return true;
        }

        if(!this.isOwner) {
            return false;
        }

        const meta=this.controller.getCommentableMeta(this);

        return false;
    }

    @computed
    get canReport() {
        return core.currentUser!=null&&this.userId!==core.currentUser.id;
    }

    @computed
    get canRestore() {
        return this.canModerate;
    }

    @computed
    get canVote() {
        return !this.isOwner;
    }

    @computed
    get isDeleted() {
        return this.deletedAt!=null;
    }

    @computed
    get isEdited() {
        return this.editedAt!=null;
    }

    @computed
    get isOwner() {
        return core.currentUser!=null&&this.userId===core.currentUser.id;
    }

    toJson(): CommentJson {
        return {
            commentable_id: this.commentableId,
            commentable_type: this.commentableType,
            created_date: this.createdAt,
            deleted_date: this.deletedAt,
            edited_date: this.editedAt,
            id: this.id,
            message: this.message,
            parent_id: this.parentId,
            pinned: this.pinned,
            replies_count: this.repliesCount,
            user_id: this.userId,
        };
    }
}