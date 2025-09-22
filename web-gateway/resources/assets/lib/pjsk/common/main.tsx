import { Dialog,DialogContent,DialogContentText,DialogTitle,ThemeProvider } from "@mui/material";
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
        const announce=this.controller.Announce;
        if(announce===undefined) {
            return false;
        }
        return (
            <ThemeProvider theme={darkTheme}>
                <Dialog fullWidth maxWidth={"md"} open={this.controller.IsOpenAnnounce} onClose={() => this.controller.OnAnnounceClose()}>
                    <DialogContent sx={{ padding: 0 }}>
                        <DialogTitle>{announce.title}</DialogTitle>
                        <DialogContentText sx={{ padding: "1rem 0 0", color: "darkgreen"}} children={<pre dangerouslySetInnerHTML={{ __html: announce.message }} />}>
                        </DialogContentText>
                    </DialogContent>
                </Dialog>
            </ThemeProvider>
        );
    }

}