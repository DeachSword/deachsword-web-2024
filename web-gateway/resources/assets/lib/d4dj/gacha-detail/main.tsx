import { Accordion, AccordionDetails, AccordionSummary, Button, Stack, ThemeProvider, Typography } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import { tran4ds } from "utils/i18n";
import Controller from "./controller";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';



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
                    <div>
                        {this.renderGachaDraw()}
                    </div>
                </Stack>
            </ThemeProvider>
        );
    }

    private renderGachaDraw() {
        return (
            <>
                <h3>{tran4ds('gacha-detail_draw-title')}</h3>
                <div className="ms-4">
                    <Stack spacing={2} >
                        <Stack
                            direction="row"
                            alignItems="center"
                            spacing={2} >
                            {this.controller.GachaDrawOpts.map((v) => (
                                <Button
                                    variant="contained"
                                    disabled={!this.controller.CanGachaExec}
                                    onClick={() => this.controller.exec(v.draw_amount, v.stock_id, v.stock_amount)}
                                >
                                    使用{this.controller.GetStockNameById(v.stock_id)}
                                    抽{v.draw_amount}次
                                </Button>
                            ))}
                        </Stack>
                        <div className="gacha-draw-res row row-cols-5 g-1">
                        </div>
                        <div className="row row-cols-2 g-0">
                            <div className="col">
                                <canvas className="gacha-draw-charts"></canvas>
                            </div>
                            <div className="col">
                                <canvas className="gacha-draw-charts_pickup"></canvas>
                            </div>
                        </div>
                        <Accordion>
                            <AccordionSummary
                                expandIcon={<ExpandMoreIcon />}
                                aria-controls="panel1a-content"
                                id="panel1a-header"
                            >
                                <Typography>{tran4ds('gacha-detail_draw-res_all-title')}</Typography>
                            </AccordionSummary>
                            <AccordionDetails>
                                <div className="gacha-draw-res_all row row-cols-6 g-0"></div>
                            </AccordionDetails>
                        </Accordion>
                    </Stack>
                </div>
            </>
        )
    }
}