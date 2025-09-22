import {
    ThemeProvider,
} from '@mui/material/styles';
import Chip from "@mui/material/Chip";
import Paper from "@mui/material/Paper";
import Grid from "@mui/material/Grid";
import { CommentExtendedJson } from "interfaces/PJSK/comment-extended-json";
import * as React from "react";
import { darkTheme } from "utils/common";
import Typography from "@mui/material/Typography";
import Stack from "@mui/material/Stack";
import Divider from "@mui/material/Divider";
import Link from "@mui/material/Link";
import { action,makeObservable,observable,runInAction } from "mobx";
import { CommentBundleJson,PrskUserProfileData } from "interfaces/PJSK/comment-bundle-json";
import { isEqual } from "lodash";
import { observer } from "mobx-react";
import CommentEditor from "./comment-editor";
import { CommentEditMode,PostParams,XhrPostParams,postXhrKeyId } from "./comments-controller";
import { checkIsLogin } from 'utils/common';
import { aroute as route,onXhrError as onError,onXhrError } from 'utils/ajax';
import TimeWithTooltip from "./common/time-with-tooltip";
import Button from "@mui/material/Button";
import CommentShowMore from './comment-show-more';

interface Props {
    cmts: CommentBundleJson
    api_paths: any;
}

interface State {
    commentIdsByParentId: Partial<Record<number,number[]>>;
    comments: Partial<Record<number,CommentExtendedJson>>;
    hasMore: Partial<Record<number,boolean>>;
    pinnedCommentIds: number[];
    sort: string;
    topLevelCount: number;
    total: number;
    users: Partial<Record<string,PrskUserProfileData>>;
}

interface XhrCollection {
    [Delete: `delete-${number}`]: JQuery.jqXHR<CommentBundleJson>;
    [Load: `load-${number}`]: JQuery.jqXHR<CommentBundleJson>;
    [Pin: `pin-${number}`]: JQuery.jqXHR<CommentBundleJson>;
    [Post: `${CommentEditMode}-${number|string}`]: JQuery.jqXHR<CommentBundleJson>;
    [Vote: `vote-${number}`]: JQuery.jqXHR<CommentBundleJson>;
    follow: JQuery.jqXHR<void>;
    sort: JQuery.jqXHR<CommentBundleJson>;
}

function initialState() {
    return {
        commentIdsByParentId: {},
        comments: {},
        hasMore: {},
        pinnedCommentIds: [],
        sort: 'new',
        topLevelCount: 0,
        total: 0,
        users: {},
    };
}

@observer
export default class PrskComments extends React.Component<Props> {
    @observable state: State;
    private destroyed=false;
    @observable private xhr: Partial<XhrCollection>={};
    @observable private showNewReply=0;
    @observable private expandReplies: boolean=false;
    @observable private editing=0;

    constructor(props: Props) {
        super(props);

        this.state=initialState();
        const initialBundle=this.props.cmts;
        this.loadBundle(initialBundle,false,true);

        makeObservable(this);

        document.addEventListener('turbolinks:before-cache',this.destroy);
    }

    private addComment(commentJson: CommentExtendedJson) {
        const id=commentJson.id;
        if(this.state.comments[id]?.et!==commentJson.et) {
            this.state.comments[id]=commentJson;
        }
    }
    private replies(cmt: CommentExtendedJson) {
        const ids=this.state.commentIdsByParentId[cmt.id];

        return this.getComments(ids);
    }

    private addCommentId(comment: CommentExtendedJson,append: boolean) {
        const parentId=comment.pid??0;
        this.state.commentIdsByParentId[parentId]??=[];

        // The `?? []` shouldn't ever happen.
        const ids=this.state.commentIdsByParentId[parentId]??[];
        const newId=comment.id;
        if(!ids.includes(newId)) {
            if(append) {
                ids.push(newId);
            } else {
                ids.unshift(newId);
            }
        }
    }

    getComments(ids: number[]|undefined) {
        const ret=[];

        for(const id of ids??[]) {
            const comment=this.state.comments[id];

            if(comment!=null) {
                ret.push(comment);
            }
        }

        return ret;
    }

    get topLevelComments() {
        return this.getComments(this.state.commentIdsByParentId[0]??[]);
    }

    get pinnedComments() {
        return this.getComments(this.state.pinnedCommentIds);
    }

    getUser(id: string|null|undefined) {
        return id==null? undefined:this.state.users[id];
    }

    profileRender(uid: string|null|undefined) {
        const user=this.getUser(uid);
        return <div style={{ maxWidth: "6rem",width: "100%" }} dangerouslySetInnerHTML={{ __html: user?.picture??"" }}></div>
    }
    private parentComment(cmt: CommentExtendedJson) {
        return cmt.pid==null
            ? undefined
            :this.state.comments[cmt.pid];
    }

    private renderComment(cmt: CommentExtendedJson,expandReplies?: boolean) {
        if(cmt.dt) {
            return;
        }
        const user=this.getUser(cmt.uid);
        const parent=this.parentComment(cmt);
        return (
            <>
                <Grid container spacing={2}>
                    <Grid size={{ xs: 3,lg: 2 }} sx={{
                        justifyContent: "center",
                        display: "flex"
                    }}>
                        {this.profileRender(cmt.uid)}
                    </Grid>
                    <Grid size={{ xs: 9,lg: 10 }}>
                        <Stack spacing={1}>
                            <Stack spacing={1} direction={"row"}>
                                <Link href={user?.url??"#"} underline="hover">
                                    <Typography variant="subtitle1" component="div">
                                        {cmt.un}
                                    </Typography>
                                </Link>
                                {parent!==undefined&&<Typography variant="subtitle2" component="span">
                                    <span className='fas fa-reply' />
                                    {` ${parent.un}`}
                                </Typography>}
                            </Stack>
                            {this.editing===cmt.id? <div className='comment__editor'>
                                <CommentEditor
                                    close={this.onCloseEdit}
                                    controller={this}
                                    id={cmt.id}
                                    message={cmt.ms}
                                />
                            </div>
                                :<Typography variant="subtitle2" component="div">
                                    {cmt.ms}
                                </Typography>}
                            {this.renderFooter(cmt)}

                            {this.renderReplyBox(cmt)}
                        </Stack>
                    </Grid>
                </Grid>
                {cmt.replies_count>0&&
                    <div className='comment__replies'>
                        {this.replies(cmt).map((v) => this.renderComment(v))}
                    </div>
                }
            </>);
    }

    private renderFooter(cmt: CommentExtendedJson) {
        return (
            <Stack spacing={1} direction={"row"} alignItems="center">

                <Typography variant="caption" component="div">
                    <TimeWithTooltip dateTime={cmt.ct} relative />
                </Typography>

                {this.renderReplyButton(cmt)}
                {this.renderEdit(cmt)}
                {this.renderDelete(cmt)}
            </Stack>
        );
    }

    private renderEdit(cmt: CommentExtendedJson) {
        if(cmt.dt!=null||cmt.uid!=this.props.cmts.me) return;

        return (
            <div className='comment__row-item'>
                <Button
                    className='comment__action'
                    onClick={() => this.onToggleEdit(cmt.id)}
                    size="small"
                >
                    編輯
                </Button>
            </div>
        );
    }


    private renderReplyButton(cmt: CommentExtendedJson) {
        if(cmt.dt!=null) return;

        return (
            <div className='comment__row-item'>
                <Button
                    className='comment__action'
                    onClick={() => this.onToggleNewReply(cmt.id)}
                    size="small"
                >
                    回覆
                </Button>
            </div>
        );
    }
    private renderReplyBox(cmt: CommentExtendedJson) {
        if(this.showNewReply!==cmt.id) return;

        return (
            <div className='comment__reply-box'>
                <CommentEditor
                    close={this.onCloseReplyBox}
                    commentableMeta={this.props.cmts.commentable_meta}
                    controller={this}
                    onPosted={this.onReplyPosted}
                    parent={cmt}
                />
            </div>
        );
    }

    @action
    private readonly onReplyPosted=(type: CommentEditMode) => {
        this.expandReplies=type==='reply';
    };

    @action
    private readonly onCloseReplyBox=() => {
        this.showNewReply=0;
    };

    @action
    private readonly onToggleEdit=(id: number) => {
        this.editing=id;
    };

    @action
    private readonly onToggleNewReply=(id: number) => {
        this.showNewReply=id;
    };


    @action
    private readonly onCloseEdit=() => {
        this.editing=0;
    };

    private renderDelete(cmt: CommentExtendedJson) {
        if(cmt.dt!=null||cmt.uid!=this.props.cmts.me) return;

        return (
            <div className='comment__row-item'>
                <Button
                    className='comment__action'
                    onClick={() => this.apiDelete(cmt)}
                    size="small"
                >
                    刪除
                </Button>
            </div>
        );
    }

    private renderComments(comments: CommentExtendedJson[],pinned: boolean) {
        const expandReplies=pinned? false:undefined;

        return comments.map((comment) => this.renderComment(comment,expandReplies));
    }

    render() {
        const topLevelComments=this.topLevelComments;
        const comments=topLevelComments.filter((comment) => !comment.pinned);
        const pinnedComments=this.pinnedComments;

        return (
            <ThemeProvider theme={darkTheme} >
                <Paper sx={{ p: 2 }}>
                    <Stack
                        spacing={1}
                        divider={<Divider flexItem />}
                    >
                        <h3>留言 <Chip label={this.props.cmts.total} /></h3>
                        {pinnedComments.length>0&&
                            <div className=''>
                                {this.renderComments(pinnedComments,true)}
                            </div>
                        }
                        <div className='comments__new'>
                            <CommentEditor
                                commentableMeta={this.props.cmts.commentable_meta}
                                controller={this}
                                focus={false}
                            />
                        </div>
                        {comments.length===0
                            ? (
                                <div className="p-2 text-center">
                                    <Typography>
                                        {pinnedComments.length===0? "還沒有任何人留言":"還沒有其他留言"}
                                    </Typography>
                                </div>
                            ):(
                                <React.Fragment>
                                    {this.renderComments(comments,false)}
                                </React.Fragment>
                            )}

                    </Stack>
                </Paper>
            </ThemeProvider>
        );
    }

    @action
    private loadBundle(bundle: CommentBundleJson,append=true,initial=false) {
        if(initial) {
            this.state.commentIdsByParentId[0]=[];
            const comments=this.state.commentIdsByParentId[0];
            bundle.comments.forEach((comment) => {
                comments.push(comment.id);
                this.addComment(comment);
            });
        } else {
            bundle.comments.forEach((comment) => {
                this.addCommentId(comment,append);
                this.addComment(comment);
            });
        }

        bundle.included_comments.forEach((comment) => {
            this.addCommentId(comment,true);
            this.addComment(comment);
        });
        this.state.pinnedCommentIds=[];
        (bundle.pinned_comments??[]).forEach((comment) => {
            this.state.pinnedCommentIds.push(comment.id);
            this.addComment(comment);
        });

        this.state.hasMore[bundle.has_more_id]=bundle.has_more;
        if(bundle.top_level_count!=null&&bundle.total!=null) {
            this.state.topLevelCount=bundle.top_level_count;
            this.state.total=bundle.total;
        }

        for(const user of bundle.users) {
            const id=user.id;
            if(!isEqual(this.state.users[id],user)) {
                this.state.users[id]=user;
            }
        }
    }

    isPosting(postParams: PostParams) {
        return this.xhr[`${postParams.mode}-${postXhrKeyId(postParams)}`]!=null;
    }

    componentDidMount() {
        new window.LazyLoad({});
    }

    componentDidUpdate() {
        new window.LazyLoad({});
    }

    @action
    apiPost(postParams: PostParams,doneCallback: () => void) {
        if(this.isPosting(postParams)) return;

        if(!checkIsLogin()) return;

        const params: XhrPostParams={
            comment: { message: postParams.message },
        };

        let url=route(this.props.api_paths,'comments.store');
        let method='POST';

        switch(postParams.mode) {
            case 'edit':
                if(postParams.id==null) {
                    throw new Error('missing post id in edit mode');
                }
                url=route(this.props.api_paths,'cmt.update',{ comment: postParams.id });
                method='PUT';
                break;

            case 'new':
                if(postParams.commentableMeta==null||!('id' in postParams.commentableMeta)) {
                    throw new Error('missing commentable meta in new mode');
                }
                url=route(this.props.api_paths,'cmt.new',{
                    'postId': postParams.commentableMeta.id!
                });
                params.comment.commentable_type=postParams.commentableMeta.type;
                params.comment.commentable_id=postParams.commentableMeta.id;
                break;

            case 'reply':
                if(postParams.parentId==null) {
                    throw new Error('missing parent in reply mode');
                }
                url=route(this.props.api_paths,'cmt.new',{
                    'postId': postParams.parentId
                });
                params.comment.parent_id=postParams.parentId;
                break;

            default:
                throw new Error('unsupported mode');
        }

        const xhrKey=`${postParams.mode}-${postXhrKeyId(postParams)}` as const;

        this.xhr[xhrKey]=$.ajax(url,{ data: params,method });
        this.xhr[xhrKey]
            ?.always(action(() => {
                delete (this.xhr[xhrKey]);
            })).done((bundle) => runInAction(() => {
                doneCallback();
                this.loadBundle(bundle,false);
            })).fail(onError);
    }


    private isDeleting(comment: CommentExtendedJson) {
        return this.xhr[`delete-${comment.id}`]!=null;
    }

    @action
    apiDelete(comment: CommentExtendedJson) {
        if(this.isDeleting(comment)||!confirm("確定刪除嗎?")) return;

        const xhrKey=`delete-${comment.id}` as const;
        this.xhr[xhrKey]=$.ajax(route(this.props.api_paths,'cmt.destroy',{ comment: comment.id }),{ method: 'DELETE' });

        this.xhr[xhrKey]
            ?.done((bundle) => this.loadBundle(bundle))
            .fail(onError)
            .always(action(() => {
                delete (this.xhr[xhrKey]);
            }));
    }


    readonly destroy=() => {
        if(this.destroyed) return;

        document.removeEventListener('turbolinks:before-cache',this.destroy);
        // abortXhrCollection(this.xhr);
        // this.stateStore();
        this.destroyed=true;
    };
}