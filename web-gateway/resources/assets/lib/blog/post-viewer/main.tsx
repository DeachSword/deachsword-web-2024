
import { Stack,ThemeProvider,} from "@mui/material";
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import Controller from "./controller";
import Comments from 'components/comments';

interface Props {
    container: HTMLElement;
    newBody: HTMLElement;
}


@observer
export default class Main extends React.Component<Props> {
    @observable private controller: Controller;

    constructor(props: Props) {
        super(props);

        this.controller=new Controller(this.props.container,this.props.newBody);

        makeObservable(this);
    }

    render() {
        return <ThemeProvider theme={darkTheme}>
            <Stack spacing={2}>
                {this.controller.settings.post_info? (<Comments
                    baseCommentableMeta={{
                        id: this.controller.settings.post_info.id,
                        type: 'blog-post',
                    }}
                    api_paths={this.controller.settings.end_point}
                    controllerStateSelector='#json-comments'
                    modifiers='page-extra'
                />):null}
            </Stack>
        </ThemeProvider>
    }
    
    componentDidMount() {
        const script = document.createElement("script");
    
        script.src = "https://s.imgur.com/min/embed-controller.js";
        script.async = !0;
    
        document.body.appendChild(script);
        if(!window.imgurEmbed) {
            window.imgurEmbed={
                tasks: $(".imgur-embed-pub").length
            };
        }
        window.imgurEmbed.createIframe? imgurEmbed.createIframe():imgurEmbed.tasks++;
//# sourceMappingURL=embed.js.map
    }
}