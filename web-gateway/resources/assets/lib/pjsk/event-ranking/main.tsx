import { Stack, ThemeProvider } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import Controller from "./controller";
import PrskComments from "components/prsk-comment";


interface Props {
    container: HTMLElement;
    newBody: HTMLElement;
}

@observer
export default class Main extends React.Component<Props> {
    @observable private controller: Controller;

    constructor(props: Props) {
        super(props);

        this.controller = new Controller(this.props.container, this.props.newBody);

        makeObservable(this);
    }

    render() {
        return (
            <ThemeProvider theme={darkTheme} >
                <Stack spacing={2}>
                    <PrskComments cmts={ this.controller.settings.cmts } api_paths={this.controller.settings.end_point} />
                </Stack>
            </ThemeProvider>
        );
    }
}