import { KeyboardArrowLeft, KeyboardArrowRight } from "@mui/icons-material";
import { Alert, Box, Button, MobileStepper, Paper, Typography } from "@mui/material";
import { Story } from "interfaces/d4dj/story-data";
import * as React from "react";
import { checkIsLogin } from "utils/common";
import { tran4ds } from "utils/i18n";

interface Props {
    story: Story,
    haveFav: boolean;
    forbiddenMsg?: string;
}

interface State {
    story: Story;
    index: number;
    haveFav: boolean;
    forbiddenMsg: string | undefined;
}

export default class StoryStepDisplayDiv extends React.Component<Props> {
    state: State;

    constructor(props: Props) {
        super(props);

        this.state = {
            story: props.story,
            index: 0,
            haveFav: props.haveFav,
            forbiddenMsg: props.forbiddenMsg
        }
    }

    render() {
        return checkIsLogin() && this.IsFav ? (
            <Box sx={{ width: '100%', flexGrow: 1 }}>
                <Paper
                    square
                    elevation={0}
                    sx={{
                        display: 'flex',
                        alignItems: 'center',
                        height: 50,
                        pl: 2,
                        bgcolor: 'background.default',
                    }}
                >
                    <Typography>{this.CurrSender}</Typography>
                </Paper>
                <Box sx={{
                    height: 255,
                    width: '100%',
                    p: 2,
                    overflowY: 'auto'
                }}>
                    {this.CurrLines.map(line => (
                        <pre style={{ color: 'black' }}>
                            {line}
                        </pre>
                    ))}
                </Box>
                <MobileStepper
                    variant="text"
                    steps={this.MaxStep}
                    position="static"
                    activeStep={this.Index}
                    nextButton={
                        <Button
                            size="small"
                            onClick={this.handleNext}
                            disabled={this.Index === this.MaxStep - 1}
                        >
                            Next
                            <KeyboardArrowRight />
                        </Button>
                    }
                    backButton={
                        <Button size="small" onClick={this.handleBack} disabled={this.Index === 0}>
                            <KeyboardArrowLeft />
                            Back
                        </Button>
                    }
                />
            </Box >
        ) : (
            <Alert variant="filled" severity="error">
                {
                    !checkIsLogin() ? (
                        <>
                            {tran4ds("msg-need_login")}
                            <Button variant="contained" href="/serverbot/sso">Login</Button>
                        </>
                    ) : this.AlertMsg}
            </Alert>
        )
    }

    get IsFav() {
        return this.state.haveFav;
    }

    get AlertMsg() {
        return this.state.forbiddenMsg ?? "無法滿足閱讀條件";
    }

    get Story() {
        return this.state.story;
    }

    get Index() {
        return this.state.index;
    }

    get MaxStep() {
        return this.state.story.msgs.length;
    }

    get CurrSender() {
        return this.state.story.msgs[this.Index].sender;
    }

    get CurrLines() {
        return this.state.story.msgs[this.Index].lines;
    }

    handleNext = () => {
        if (this.Index + 1 >= this.MaxStep) return;
        this.setState({
            index: this.Index + 1
        })
    }

    handleBack = () => {
        if (this.Index - 1 < 0) return;
        this.setState({
            index: this.Index - 1
        })
    }

    setFavStatus(bF: boolean) {
        this.setState({
            haveFav: bF
        })
    }
}