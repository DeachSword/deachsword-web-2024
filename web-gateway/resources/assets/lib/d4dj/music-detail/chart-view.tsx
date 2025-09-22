import { Box,AppBar,Tabs,Tab,Typography } from "@mui/material";
import { ChartInfo } from "interfaces/d4dj/music-detail-extended-json";
import { observer } from "mobx-react";
import * as React from "react";
import Controller from "./controller";

interface TabPanelProps {
    children?: React.ReactNode;
    index: number;
    value: number;
}

function TabPanel(props: TabPanelProps) {
    const { children,value,index,...other }=props;

    return (
        <div
            role="tabpanel"
            hidden={value!==index}
            id={`vertical-tabpanel-${index}`}
            aria-labelledby={`vertical-tab-${index}`}
            {...other}
        >
            {value===index&&(
                <Box sx={{ p: 3 }}>
                    <Typography>{children}</Typography>
                </Box>
            )}
        </div>
    );
}

function ChartDiffName(diff: number) {
    switch(diff) {
        case 1: return 'E'
        case 2: return 'N'
        case 3: return 'H'
        case 4: return 'EX'
    }
    return 'Unkown';
}

interface Props {
    controller: Controller;
}

@observer
export default class ChartView extends React.Component<Props> {

    render() {
        let controller=this.props.controller;
        let charts=controller.Charts;
        return (
            <Box component="section" sx={{ width: '100%',flexGrow: 1,display: 'flex',flexDirection: "row !important" }}>
                <Tabs
                    orientation="vertical"
                    value={controller.ChartViewIndex}
                    onChange={this.handleChange}
                    indicatorColor="secondary"
                    textColor="inherit"
                >
                    {charts.map(chart => (
                        <Tab label={ChartNameLabel(chart)} />
                    ))}
                </Tabs>
                <Box sx={{
                    width: '100%',
                    overflowX: 'auto'
                }}>
                    {charts.map((chart,i) => (
                        <TabPanel value={controller.ChartViewIndex} index={i}>
                            <div>
                                <img
                                    srcSet={controller.getChartViewImgByDifficulty(chart.difficulty)}
                                    loading="lazy"
                                    className="MaxDJPower"
                                    style={{ width: "unset" }}
                                />
                            </div>
                        </TabPanel>
                    ))}
                </Box>
            </Box>
        );
    }

    handleChange=(event: React.SyntheticEvent,newValue: number) => {
        this.props.controller.onChartViewIndexChanged(newValue);
    };
}

export function ChartNameLabel(chart: ChartInfo) {
    return `${ChartDiffName(chart.difficulty)} [${chart.overrideLevel&&(chart.overrideLevel.length>0)? chart.overrideLevel:chart.level}]`
}