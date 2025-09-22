import { CommonExtendedJson } from "interfaces/blog/common-extended-json";
import { action,computed,makeObservable,observable,runInAction } from "mobx";
import { setI18n } from "utils/i18n";
import { parseJson } from "utils/json";
import JoditEditor,{ Jodit } from "jodit-react";
import * as React from "react";
import { CreatePostResp } from "interfaces/blog/api-resp";
import { aroute,onXhrError } from "utils/ajax";

interface State {
    title: string
    text: string
}

export default class Controller {
    @observable state: State;
    @observable settings: CommonExtendedJson;
    @observable private xhr: JQuery.jqXHR<ApiResp<CreatePostResp>>|null=null;

    constructor(private container: HTMLElement,private newBody: HTMLElement) {
        let state: State|null=null;
        try {
            state=JSON.parse(this.container.dataset.state??'null') as (State|null);
        } catch {
            // Do nothing if failed parsing.
        }

        if(state==null) {
            state={
                title: "",
                text: ""
            };
        }

        this.state=state;
        const _settings=parseJson<CommonExtendedJson>('json-blog-ext');
        this.settings=_settings;
        setI18n(this.settings.i18n);
        this.initState(this.settings);

        makeObservable(this);

        $(document).on('turbolinks:before-cache',this.saveState);
    }

    @computed
    get postInfo() {
        return this.settings.post_info;
    }

    @computed
    get mode() {
        return this.postInfo && this.postInfo.id > 0 ? 'update' : 'store';
    }

    @computed
    get currTitle() {
        return this.state.title;
    }

    @computed
    get currText() {
        return this.state.text;
    }

    @computed
    get JoditEditorConfig() {
        return {
            readonly: false,
            language: "zh_tw",
        };
    }

    initEditor=() => {
        return <JoditEditor
            className="DSBlogContent"
            config={this.JoditEditorConfig}
            onBlur={this.handleBlurAreaChange}
            onChange={this.onEditorChanged}
            value={this.currText}
        />
    }

    @action
    initState=(settings: CommonExtendedJson) => {
        if(settings.post_info) {
            this.state.title=settings.post_info.title!;
            this.state.text=settings.post_info.raw_html!;
        }
    }

    @action
    onEditorChanged=(value: string) => {
        //this.state.text=value;
    }

    @action
    handleBlurAreaChange=(textAreaValue: string) => {
        console.log('handleBlurAreaChange',textAreaValue);
        this.state.text=textAreaValue;
    }

    @action
    onTitleChanged=(event: React.ChangeEvent<HTMLInputElement>) => {
        this.state.title=event.target.value;
    }

    @action
    onCreateButtonClicked=() => {
        if(this.xhr!=null) return;

        runInAction(() => {
            let raw_html=this.state.text;
            if(confirm("確定創建文章嗎?"+raw_html)) {
                this.xhr=$.ajax(aroute(this.settings.end_point,'post.store',{}),{
                    data: {
                        title: this.state.title,
                        raw_html: raw_html
                    },
                    method: 'POST',
                });

                this.xhr.done((res) => runInAction(() => {
                    if(res.result) {
                        if(res.result.id!=-1) {
                            if(res.result.data) {
                                window.location.href=res.result.data.url;
                            }
                        } else {
                            alert("失敗: "+res.result.reason);
                        }
                    } else {
                        alert("失敗: "+JSON.stringify(res));
                    }
                })).fail(
                    (xhr,status) => onXhrError(xhr,status)
                ).always(action(() => {
                    this.xhr=null;
                }));
            }
        })
    }

    @action
    onUpdateButtonClicked=() => {
        if(this.xhr!=null) return;

        runInAction(() => {
            let raw_html=this.state.text;
            if(confirm("確定更新文章嗎?"+this.currTitle)) {
                this.xhr=$.ajax(aroute(this.settings.end_point,'post.update',{}),{
                    data: {
                        title: this.state.title,
                        raw_html: raw_html
                    },
                    method: 'PUT',
                });

                this.xhr.done((res) => runInAction(() => {
                    if(res.result) {
                        if(res.result.id!=-1) {
                            if(res.result.data) {
                                window.location.href=res.result.data.url;
                            }
                        } else {
                            alert("失敗: "+res.result.reason);
                        }
                    } else {
                        alert("失敗: "+JSON.stringify(res));
                    }
                })).fail(
                    (xhr,status) => onXhrError(xhr,status)
                ).always(action(() => {
                    this.xhr=null;
                }));
            }
        })
    }

    destroy() {
        this.saveState();
        $(document).off('turbolinks:before-cache',this.saveState);
    }

    private readonly saveState=() => {
        this.container.dataset.state=JSON.stringify(this.state);
    };
}