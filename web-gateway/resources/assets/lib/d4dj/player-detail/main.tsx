import { Chip, Stack, ThemeProvider } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import { tran4ds } from "utils/i18n";
import ChartClearView from "./chart-clear-view";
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

        this.controller = new Controller(this.props.container, this.props.newBody);

        makeObservable(this);
    }

    render() {
        return (
            <ThemeProvider theme={darkTheme} >
                <Stack spacing={2}>
                    <section>
                        <h3>{tran4ds('player-detail--chartClearInfo-title')} <Chip label={this.controller.MusicChartData.length} /></h3>
                        <div className="ms-4">
                            <ChartClearView controller={this.controller} />
                        </div>
                    </section>
                </Stack>
            </ThemeProvider>
        );
    }
}