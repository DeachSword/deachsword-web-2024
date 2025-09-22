
import { Button, Stack,TextField,ThemeProvider,} from "@mui/material";
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import Controller from "./controller";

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
                {this.renderTitleEditor()}
                {this.renderEditor()}
                {this.controller.mode === 'store' ? (<Button variant="contained" onClick={this.controller.onCreateButtonClicked}>創建文章</Button>) : (<Button variant="contained" onClick={this.controller.onUpdateButtonClicked}>更新文章</Button>)}
            </Stack>
        </ThemeProvider>
    }

    renderTitleEditor() {
        return <TextField id="post_title" label="標題" variant="filled" value={this.controller.currTitle} onChange={this.controller.onTitleChanged} />;
    }

    renderEditor() {
        return this.controller.initEditor();
    }

}