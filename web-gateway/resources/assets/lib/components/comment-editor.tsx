
import TextareaAutosize from 'components/textarea-autosize';
import { CommentableMetaJson } from 'interfaces/comment-json';
import { action,computed,makeObservable,observable } from 'mobx';
import { observer } from 'mobx-react';
import Comment from 'models/comment';
import core from 'ds-core-singleton';
import * as React from 'react';
import { classWithModifiers,Modifiers } from 'utils/css';
import { InputEventType,makeTextAreaHandler,TextAreaCallback } from 'utils/input-handler';
import BigButton from './big-button';
import Controller,{ CommentEditMode,PostParams } from './comments-controller';
import { Spinner } from './spinner';
import UserAvatar from './user-avatar';
import { tran4ds as trans } from 'utils/i18n';
import { Box,Stack } from '@mui/material';
import PrskComments from './prsk-comment';
import { CommentExtendedJson } from 'interfaces/PJSK/comment-extended-json';

interface Props {
  close?: () => void;
  commentableMeta?: CommentableMetaJson;
  controller: Controller|PrskComments;
  focus?: boolean;
  id?: number;
  message?: string;
  modifiers?: Modifiers;
  onPosted?: (mode: CommentEditMode) => void;
  parent?: Comment|CommentExtendedJson;
  profileRender?: () => any;
}

const bn='comment-editor';

const buttonTextKey: Record<CommentEditMode,string>={
  edit: 'save',
  new: 'post',
  reply: 'reply',
};

@observer
export default class CommentEditor extends React.Component<Props> {
  private readonly handleKeyDown;
  @observable private message: string;
  @observable private readonly posting=false;
  private readonly textarea=React.createRef<HTMLTextAreaElement>();
  private readonly xhr: JQuery.jqXHR<unknown>|null=null;

  @computed
  private get canComment() {
    if(core.currentUser==null) return false;
    return true;
    return this.mode==='edit'||this.canNewCommentReason==null;
  }

  private get canNewCommentReason() {
    return trans('authorization.comment.store.disabled');
  }

  private get isValid() {
    return this.message.length>0;
  }

  private get initialMessage() {
    return this.props.message??'';
  }

  @computed
  private get mode() {
    return this.props.parent!=null
      ? 'reply'
      :this.props.id!=null
        ? 'edit'
        :'new';
  }

  @computed
  private get placeholder() {
    return this.canComment
      ? trans(`comments.placeholder.${this.mode}`)
      :(this.canNewCommentReason??undefined);
  }

  constructor(props: Props) {
    super(props);

    this.handleKeyDown=makeTextAreaHandler(this.handleKeyDownCallback);
    this.message=this.initialMessage;

    makeObservable(this);
  }

  componentDidMount() {
    if((this.props.focus??true)&&this.textarea.current!=null) {
      this.textarea.current.selectionStart=-1;
      this.textarea.current.focus();
    }
  }

  componentWillUnmount() {
    this.xhr?.abort();
  }

  render() {
    const blockClass=classWithModifiers(bn,this.props.modifiers,{ fancy: this.mode==='new' });

    return (
      <Stack spacing={1} className={blockClass}>
        <Stack
          direction="row"
          spacing={{ md: 2 }}
        >
          {this.mode==='new'&&
            <Box className={`${bn}__avatar`} sx={{ display: { xs: 'none',md: 'block' } }}>
              {this.props.profileRender? this.props.profileRender():(<UserAvatar modifiers='full-circle' user={core.currentUser} />)}
            </Box>
          }

          <TextareaAutosize
            className={`${bn}__message`}
            disabled={!this.canComment||this.posting}
            innerRef={this.textarea}
            onChange={this.onChange}
            onKeyDown={this.handleKeyDown}
            placeholder={this.placeholder}
            value={this.message}
          />
        </Stack>
        <Stack
          direction="row"
          justifyContent="flex-end"
          alignItems="center"
          spacing={1}
          className={`${bn}__footer`}
        >
          <Box className={`${bn}__footer-item ${bn}__footer-item--notice hidden-xs`} sx={{ display: { xs: 'none',md: 'block' } }}>
            {this.canComment&&trans('comments.editor.textarea_hint._',{
              action: trans(`comments.editor.textarea_hint.${this.mode}`),
            })}
          </Box>

          {this.props.close!=null&&
            <div className={`${bn}__footer-item`}>
              <BigButton
                disabled={this.posting}
                modifiers='comment-editor'
                props={{ onClick: this.props.close }}
                text={trans('common.buttons.cancel')}
              />
            </div>
          }

          {core.currentUser!=null
            ? (
              <div className={`${bn}__footer-item`}>
                <BigButton
                  disabled={!this.isValid}
                  isBusy={this.posting}
                  modifiers='comment-editor'
                  props={{ onClick: this.post }}
                  text={{
                    top: this.posting
                      ? <Spinner modifiers='center-inline' />
                      :trans(`common.buttons.${buttonTextKey[this.mode]}`),
                  }}
                />
              </div>
            ):(
              <div className={`${bn}__footer-item`}>
                <BigButton
                  extraClasses={['js-user-link']}
                  modifiers='comment-editor'
                  text={trans(`comments.guest_button.${this.mode}`)}
                />
              </div>
            )
          }
        </Stack>
      </Stack>
    );
  }

  private readonly close=() => {
    if(this.props.close==null) return;

    if(this.initialMessage!==this.message&&!confirm(trans('common.confirmation_unsaved'))) return;

    this.props.close();
  };

  private readonly handleKeyDownCallback: TextAreaCallback=(type) => {
    if(type===InputEventType.Cancel) {
      this.close();
    } else if(type===InputEventType.Submit) {
      this.post();
    }
  };

  @action
  private readonly onChange=(e: React.ChangeEvent<HTMLTextAreaElement>) => {
    this.message=e.currentTarget.value;
  };

  @action
  private readonly post=() => {
    const postParams: PostParams={
      commentableMeta: this.props.commentableMeta,
      id: this.props.id,
      message: this.message,
      mode: this.mode,
      parentId: this.props.parent?.id,
    };

    if(this.props.controller.isPosting(postParams)) return;

    if(this.mode==='edit'&&this.message===(this.props.message??'')) {
      this.props.close?.();

      return;
    }

    this.props.controller.apiPost(postParams,action(() => {
      this.message='';
      this.props.onPosted?.(this.mode);
      this.props.close?.();
    }));
  };
}