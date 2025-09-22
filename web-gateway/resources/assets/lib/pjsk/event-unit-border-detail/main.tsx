
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import Controller,{ ViewSettingKey,ViewSettingVal } from "./controller";
import EChartsReactCore from "echarts/mgr/EChartsReactCore";
import {
    LineChart,
    BarChart,
} from 'echarts/charts';
import {
    GridComponent,
    TooltipComponent,
    TitleComponent,
    LegendComponent,
} from 'echarts/components';
import {
    CanvasRenderer,
} from 'echarts/renderers';
import { LabelLayout } from 'echarts/features';

import * as echarts from 'echarts/core';
import { ThemeProvider } from "@mui/material/styles";
import Stack from "@mui/material/Stack";
import Skeleton from "@mui/material/Skeleton";
import Box from "@mui/material/Box";
import Typography from "@mui/material/Typography";
import { Button,ButtonGroup } from "@mui/material";

echarts.use(
    [TitleComponent,TooltipComponent,GridComponent,LineChart,CanvasRenderer,LegendComponent,BarChart,LabelLayout]
);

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
        return (
            <ThemeProvider theme={darkTheme} >
                <Stack spacing={2} className="SekaiWorlds" component={"section"}>
                    {this.renderTops()}
                    {this.renderTopRankRanges()}
                    {this.renderTopBirthdays()}
                    {this.renderWorldBloomSummary()}
                </Stack>
            </ThemeProvider>
        );
    }

    renderViewSetting(view_key: ViewSettingKey) {
        const view_setting=this.controller.getViewSetting(view_key);
        return <ButtonGroup variant="outlined" sx={{ justifyContent: "flex-end" }}>
            <Button variant={(view_setting==ViewSettingVal.LIMITED||view_setting==ViewSettingVal.NOTSET)? "contained":undefined} onClick={() => this.controller.ChangeViewSetting(view_key,ViewSettingVal.LIMITED)}>限定</Button>
            <Button variant={view_setting==ViewSettingVal.NOT_LIMITED? "contained":undefined} onClick={() => this.controller.ChangeViewSetting(view_key,ViewSettingVal.NOT_LIMITED)} disabled={this.controller.IsMstLoaded(["today_brioche_for_kagamine_11"])}>非限定</Button>
            <Button variant={view_setting==ViewSettingVal.ALL? "contained":undefined} onClick={() => this.controller.ChangeViewSetting(view_key,ViewSettingVal.ALL)}>綜合</Button>
        </ButtonGroup>
    }

    renderTops() {
        return <section className="SekaiWorld">
            <h3>Tops</h3>
            {this.renderViewSetting(ViewSettingKey.TOPS)}
            {this.renderWithOverlay(["event","event_ranking_summary"],(<EChartsReactCore
                echarts={echarts}
                option={this.controller.EChartOptionByTops()}
                style={
                    { height: "26rem" }
                }
            />))}
        </section>;
    }

    renderTopRankRanges() {
        return <section className="SekaiWorld">
            <h3>Top Ranges</h3>
            {this.renderViewSetting(ViewSettingKey.TOP_RANK_RANGES)}
            {this.renderWithOverlay(["event","event_ranking_summary"],(<EChartsReactCore
                echarts={echarts}
                option={this.controller.EChartOptionByTopRankRanges()}
                style={
                    { height: "26rem" }
                }
            />))}
        </section>;
    }

    renderTopBirthdays() {
        return <section className="SekaiWorld">
            <h3>Top Birthdays</h3>
            {this.renderViewSetting(ViewSettingKey.TOP_BIRTHDAYS)}
            {this.renderWithOverlay(["character"],(<EChartsReactCore
                echarts={echarts}
                option={this.controller.EChartOptionByTopBirthdays()}
                style={
                    { height: "26rem" }
                }
            />))}
        </section>;
    }

    renderWorldBloomSummary() {
        return <section className="SekaiWorld">
            <h3>WorldBoom</h3>
            {this.renderWithOverlay(["world_bloom_ranking_summary"],(this.controller.WorldBlooms.length>0? (<EChartsReactCore
                echarts={echarts}
                option={this.controller.EChartOptionByTopWorldBlooms()}
                style={
                    { height: "26rem" }
                }
            />):<Box sx={{
                position: "relative",height: "26rem",width: "100%"
            }}>
                <Typography sx={{
                    position: "absolute",
                    top: "50%",
                    left: "50%",
                    transform: "translate(-50%, -50%)"
                }} variant="subtitle1" component="span">
                    沒有資料 ¯\_(ツ)_/¯
                </Typography>
            </Box>))}
        </section>;
    }

    renderWithOverlay(mst_tables: string[],el: React.JSX.Element) {
        return this.controller.IsMstLoaded(mst_tables)? (el):(<Skeleton variant="rounded" width={"100%"} height={"26rem"} />);
    }
}