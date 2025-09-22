import { observer } from 'mobx-react';
import CommentModel from 'models/comment';
import * as React from 'react';
import { classWithModifiers,mergeModifiers,Modifiers } from 'utils/css';
import { formatNumber } from 'utils/html';
import Comment from './comment';
import CommentEditor from './comment-editor';
import CommentShowMore from './comment-show-more';
import CommentsController,{ BaseCommentableMeta } from './comments-controller';
import { Spinner } from './spinner';
import { tran4ds } from 'utils/i18n';
import { Chip,Divider,Stack,Typography } from '@mui/material';

interface Props {
  baseCommentableMeta: BaseCommentableMeta;
  controllerStateSelector: string;
  api_paths: any;
  modifiers?: Modifiers;
}

@observer
export default class Comments extends React.Component<Props> {
  private readonly controller: CommentsController;

  constructor(props: Props) {
    super(props);

    this.controller=new CommentsController(this.props.controllerStateSelector,this.props.api_paths,this.props.baseCommentableMeta);
  }

  componentWillUnmount() {
    this.controller.destroy();
  }

  render() {
    const topLevelComments=this.controller.topLevelComments;
    const comments=topLevelComments.filter((comment) => !comment.pinned);
    const pinnedComments=this.controller.pinnedComments;

    return (
      <Stack
        className={classWithModifiers('comments',this.props.modifiers)}
        id='comments'
        spacing={1}
      >
        <Typography
          variant="h3"
          gutterBottom
          component="h3"
          className='comments__title'
        >
          {tran4ds('comments.title')}
          <Chip className='comments__count' label={formatNumber(this.controller.state.total)} sx={{ ml: 1 }} />
        </Typography>

        {pinnedComments.length>0&&
          <div className='comments__items comments__items--pinned'>
            {this.renderComments(pinnedComments,true)}
          </div>
        }
        <Divider />
        <div className='comments__new'>
          <CommentEditor
            commentableMeta={this.controller.commentableMeta}
            controller={this.controller}
            focus={false}
            modifiers={this.props.modifiers}
          />
        </div>
        <Divider />
        {comments.length===0
          ? (
            <Typography
              variant="body2"
              gutterBottom
              className='comments__items comments__items--empty'
              textAlign={"center"}
            >
              {pinnedComments.length===0? tran4ds('comments.empty'):tran4ds('comments.empty_other')}
            </Typography>

          ):(
            <Stack
              spacing={1}
              className={classWithModifiers('comments__items',{ loading: this.controller.nextState.sort!=null })}
              sx={{
                width: '100%',
                maxWidth: {
                  xs: '100%',
                  lg: 'md',
                },
                mx: {
                  xs: '0',
                  lg: 'auto !important',
                },
              }}
            >
              {this.renderComments(comments,false)}

              <CommentShowMore
                comments={topLevelComments}
                controller={this.controller}
                modifiers={mergeModifiers('top',this.props.modifiers)}
                top
                total={this.controller.state.topLevelCount}
              />
            </Stack>
          )}
      </Stack>
    );
  }

  private readonly onToggleFollow=() => {
    this.controller.apiToggleFollow();
  };

  private onToggleShowDeleted(this: void) {

  }

  private renderComment(comment: CommentModel,expandReplies?: boolean) {
    if(comment.isDeleted) {
      return;
    }

    return (
      <Comment
        key={comment.id}
        comment={comment}
        controller={this.controller}
        depth={0}
        expandReplies={expandReplies}
        modifiers={this.props.modifiers}
      />
    );
  }

  private renderComments(comments: CommentModel[],pinned: boolean) {
    const expandReplies=pinned? false:undefined;

    return comments.map((comment) => this.renderComment(comment,expandReplies));
  }

  private renderFollowToggle() {
    let icon: React.ReactNode;
    let label: string;

    if(this.controller.nextState.isFollowing!=null) {
      icon=<Spinner modifiers='center-inline' />;
    }

    if(this.controller.state.isFollowing) {
      icon??=<span className='fas fa-eye-slash' />;
      label=tran4ds('common.buttons.watch.to_0');
    } else {
      icon??=<span className='fas fa-eye' />;
      label=tran4ds('common.buttons.watch.to_1');
    }

    return (
      <button
        className='sort__item sort__item--button'
        disabled={this.controller.nextState.isFollowing!=null}
        onClick={this.onToggleFollow}
        type='button'
      >
        <span className='sort__item-icon'>{icon}</span>
        {label}
      </button>
    );
  }

  private renderShowDeletedToggle() {
    const iconClass='far fa-square';

    return (
      <button
        className='sort__item sort__item--button'
        onClick={this.onToggleShowDeleted}
        type='button'
      >
        <span className='sort__item-icon'>
          <span className={iconClass} />
        </span>
        {tran4ds('common.buttons.show_deleted')}
      </button>
    );
  }
}