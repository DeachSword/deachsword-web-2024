import { Accordion, AccordionDetails, AccordionSummary, FormControl, FormControlLabel, FormLabel, Grid, Link, Radio, RadioGroup, Stack, Typography } from "@mui/material";
import { observer } from "mobx-react";
import React from 'react';
import { aroute } from "utils/ajax";
import { tran4ds } from "utils/i18n";
import Controller, { ChartViewDiffType, ChartViewFilterType, MusicChartData } from "./controller";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';

import { Doughnut } from 'react-chartjs-2';
import { Chart as ChartJS, ArcElement, Tooltip, Legend, Title } from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import { computed } from "mobx";
ChartJS.register(ArcElement, Title, Tooltip, Legend, ChartDataLabels);

const ChartDiffColors = ['#6c757d', 'rgb(79, 215, 243)', 'rgb(114, 255, 134)', 'rgb(255, 137, 103)', 'rgb(255, 78, 111)'];

interface Props {
    controller: Controller
}

@observer
export default class ChartClearView extends React.Component<Props> {

    render() {
        const controller = this.props.controller;
        const musicCharts = controller.MusicChartData;
        const allMusic = controller.AllMusics;
        let fms = this.FilterMusics;
        return musicCharts.length > 0 ? (<Grid container spacing={{ xs: 1, md: 2 }} columns={{ xs: 1, lg: 2 }}>
            <Grid size={{ xs: 1,lg: 2 }}>
                {this.renderAllMusicClear()}
            </Grid>
            <Grid size={{ xs: 1,lg: 2 }}>
                <Accordion TransitionProps={{ unmountOnExit: true }}>
                    <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                        <Typography>{tran4ds('chart-clear-view--title')}</Typography>
                    </AccordionSummary>
                    <AccordionDetails>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend">{tran4ds('chart-clear-view--rank-type--title')}</FormLabel>
                            <RadioGroup
                                row
                                value={controller.ChartViewFilterType}
                                onChange={(_, v) => controller.SetChartViewFilterType(v)}>
                                <FormControlLabel value={ChartViewFilterType.None} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--none')} />
                                <FormControlLabel value={ChartViewFilterType.AG} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--ag')} />
                                <FormControlLabel value={ChartViewFilterType.AP} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--ap')} />
                                <FormControlLabel value={ChartViewFilterType.NOT_AG} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--not-ag')} />
                                <FormControlLabel value={ChartViewFilterType.NOT_AP} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--not-ap')} />
                            </RadioGroup>
                        </FormControl>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend">{tran4ds('chart-clear-view--diff-type--title')}</FormLabel>
                            <RadioGroup
                                row
                                value={controller.ChartViewFilterDiff}
                                onChange={(_, v) => controller.SetChartViewDiffType(v)}>
                                <FormControlLabel value={ChartViewDiffType.None} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--none')} />
                                <FormControlLabel value={ChartViewDiffType.MA} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--ma')} />
                            </RadioGroup>
                        </FormControl>
                    </AccordionDetails>
                </Accordion>
                <div className="text-muted text-end">{tran4ds('card_filter-tool_result-count')}: {fms.length}</div>
            </Grid>
            {fms.map((mcd) => {
                return (
                    <Grid size={1}>
                        <Grid container spacing={2} alignItems="center" className="h-100">
                            <Grid size={4}>
                                <Link href={aroute(controller.settings.end_point, 'music.detail', {
                                    musicId: mcd.music.id
                                })} underline="none">
                                    <div>
                                        <img srcSet={mcd.music.pic} loading="lazy" className="img-fluid"></img>
                                    </div>
                                </Link>
                            </Grid>
                            <Grid size={8}>
                                <Stack spacing={1}>
                                    <div>
                                        <span>{mcd.music.name}</span>
                                    </div>
                                    {mcd.charts.length > 0 ? mcd.charts.map(chart => (
                                        <div>
                                            <Grid container className="chart-view--chart-clear-info" sx={{
                                                '--diff': ChartDiffColors[chart.difficulty]
                                            }}>
                                                <Grid size={6} className="chart-view--chart-clear-info_lv">
                                                    {chart.lv}
                                                </Grid>
                                                <Grid size={6} className="chart-view--chart-clear-info_rank">
                                                    {GetClearRank(chart.clear_rank)}
                                                </Grid>
                                            </Grid>
                                        </div>
                                    )) : <p className="text-center">{tran4ds('chart-clear-view--no-data')}</p>}
                                </Stack>
                            </Grid>
                        </Grid>
                    </Grid>
                )
            })}
        </Grid>) : (
            <Typography className="text-center" my={2}>{tran4ds('chart-clear-view--no-data')}</Typography>
        )
    }

    renderAllMusicClear = () => {
        const controller = this.props.controller;
        const musicCharts = controller.MusicChartData;

        const C_EX_ALL = controller.GetAllChartIdsByGroup("4");
        const C_HR_ALL = controller.GetAllChartIdsByGroup("3");
        const C_NM_ALL = controller.GetAllChartIdsByGroup("2");
        const C_EZ_ALL = controller.GetAllChartIdsByGroup("1");
        const C_MA_ALL = C_EX_ALL.concat(C_HR_ALL);
        const C_AL_ALL = C_EX_ALL.concat(C_NM_ALL).concat(C_EZ_ALL);

        // AP
        const AP_CL_SELF_EX = controller.GetSelfChartIdsByGroup("4", 5);
        const AP_CL_SELF_HR = controller.GetSelfChartIdsByGroup("3", 5);
        const AP_CL_SELF_NM = controller.GetSelfChartIdsByGroup("2", 5);
        const AP_CL_SELF_EZ = controller.GetSelfChartIdsByGroup("1", 5);
        const AP_CL_SELF_MA = AP_CL_SELF_EX.concat(AP_CL_SELF_HR);
        const AP_CL_SELF_AL = AP_CL_SELF_MA.concat(AP_CL_SELF_NM).concat(AP_CL_SELF_EZ);
        const AP_CL_SELF_NL = C_AL_ALL.filter(x => !AP_CL_SELF_AL.includes(x));

        // AG
        const AG_CL_SELF_EX = controller.GetSelfChartIdsByGroup("4", 4);
        const AG_CL_SELF_HR = controller.GetSelfChartIdsByGroup("3", 4);
        const AG_CL_SELF_NM = controller.GetSelfChartIdsByGroup("2", 4);
        const AG_CL_SELF_EZ = controller.GetSelfChartIdsByGroup("1", 4);
        const AG_CL_SELF_MA = AG_CL_SELF_EX.concat(AG_CL_SELF_HR);
        const AG_CL_SELF_AL = AG_CL_SELF_MA.concat(AG_CL_SELF_NM).concat(AG_CL_SELF_EZ);
        const AG_CL_SELF_NL = C_AL_ALL.filter(x => !AG_CL_SELF_AL.includes(x));

        let labels = ["NONE", "EZ", "NM", "HR", "EX"];
        let backgroundColor = ChartDiffColors;
        let ap_data = [AP_CL_SELF_NL.length, AP_CL_SELF_EZ.length, AP_CL_SELF_NM.length, AP_CL_SELF_HR.length, AP_CL_SELF_EX.length];
        let ag_data = [AG_CL_SELF_NL.length, AG_CL_SELF_EZ.length, AG_CL_SELF_NM.length, AG_CL_SELF_HR.length, AG_CL_SELF_EX.length];
        let tl = C_AL_ALL.length;
        if (controller.ChartViewFilterDiff == ChartViewDiffType.MA) {
            labels = ["NONE", "HR", "EX"];
            backgroundColor = [ChartDiffColors[0], ChartDiffColors[3], ChartDiffColors[4]];
            tl = C_MA_ALL.length;
            ap_data = [C_MA_ALL.length - AP_CL_SELF_MA.length, AP_CL_SELF_HR.length, AP_CL_SELF_EX.length];
            ag_data = [C_MA_ALL.length - AG_CL_SELF_MA.length, AG_CL_SELF_HR.length, AG_CL_SELF_EX.length];
        }

        return <Grid container spacing={{ xs: 1, md: 2 }} columns={{ xs: 1, md: 2 }}>
            <Grid size={1}>
                <Doughnut data={{
                    labels: labels,
                    datasets: [{
                        data: ap_data,
                        backgroundColor: backgroundColor,
                        hoverOffset: 5,
                        datalabels: {
                            anchor: 'end'
                        },

                    }],
                }} options={{
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'top' as const,
                        },
                        title: {
                            display: true,
                            text: "ALL PERFECT"
                        },
                        datalabels: {
                            borderColor: 'white',
                            borderRadius: 25,
                            borderWidth: 2,
                            color: 'white',
                            font: {
                                weight: 'bold'
                            },
                            padding: 2,
                            formatter: (v) => {
                                v = Number(v);
                                return (v / tl * 100).toFixed(2) + "%";
                            }
                        }
                    },
                    layout: {
                        padding: {
                            bottom: 10
                        }
                    }
                }} />
            </Grid>
            <Grid size={1} sx={{ height: "100%" }}>
                <Doughnut
                    data={{
                        labels: labels,
                        datasets: [{
                            data: ag_data,
                            backgroundColor: backgroundColor,
                            hoverOffset: 5,
                            datalabels: {
                                anchor: 'end'
                            }
                        }],
                    }} options={{
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                position: 'top' as const,
                            },
                            title: {
                                display: true,
                                text: "ALL GREAT"
                            },
                            datalabels: {
                                borderColor: 'white',
                                borderRadius: 25,
                                borderWidth: 2,
                                color: 'white',
                                font: {
                                    weight: 'bold'
                                },
                                padding: 2,
                                formatter: (v) => {
                                    v = Number(v);
                                    return (v / tl * 100).toFixed(2) + "%";
                                },
                            }
                        },
                        layout: {
                            padding: {
                                bottom: 10
                            }
                        }
                    }} />
            </Grid>
        </Grid>
    }

    @computed
    get FilterMusics() {
        const controller = this.props.controller;
        const musicCharts = controller.MusicChartData;
        const allMusicId = controller.AllMusicIds;
        const allMusic = controller.AllMusics;
        const cvft = controller.ChartViewFilterType;
        const cvfd = controller.ChartViewFilterDiff;
        let all: MusicChartData[] = [];
        let clear: number[] = [];
        musicCharts.forEach(v => {
            let s = cvft == ChartViewFilterType.None && cvfd == ChartViewDiffType.None; // true
            clear.push(v.music.id);
            let diffs: number[] = [];
            v.charts.forEach(v2 => {
                diffs.push(v2.difficulty);
                if (cvfd == ChartViewDiffType.MA) {
                    if (v2.difficulty < 3) return;
                }
                switch (cvft) {
                    case ChartViewFilterType.None:
                        s = true;
                        return false;
                    // false
                    case ChartViewFilterType.AP:
                        if (v2.clear_rank < 5) {
                            return;
                        } else {
                            s = true
                        }
                        break;
                    case ChartViewFilterType.AG:
                        if (v2.clear_rank < 4) {
                            return;
                        } else {
                            s = true
                        }
                        break;
                    case ChartViewFilterType.NOT_AP:
                        if (v2.clear_rank >= 5) {
                            return;
                        } else {
                            s = true
                        }
                        break;
                    case ChartViewFilterType.NOT_AG:
                        if (v2.clear_rank >= 4) {
                            return;
                        } else {
                            s = true
                        }
                        break;
                }
            })
            if (s) all.push(v);
        });
        if (cvft == ChartViewFilterType.NOT_AG || cvft == ChartViewFilterType.NOT_AP) {
            allMusicId.filter(mid => !clear.includes(mid)).map(v3 => {
                all.push({
                    music: {
                        id: v3,
                        name: allMusic[v3].name,
                        bpm: 0,
                        pic: aroute(controller.settings.end_point, 'music.pic.res', {
                            mid: v3
                        }),
                        preview: '',
                    },
                    charts: []
                });
            })
        }
        return all;
    }
}

export function GetClearRank(rank: number) {
    switch (rank) {
        case 1:
            return 'NC';
        case 2:
            return 'AC';
        case 3:
            return 'FC';
        case 4:
            return 'AG';
        case 5:
            return 'AP';
    }
    return "Nil";
}

export function GetClearRankColor(rank: number) {
    switch (rank) {
        case 1:
            return 'rgba(125, 224, 217, .8)';
        case 2:
            return 'rgba(188, 189, 168, .8)';
        case 3:
            return 'rgba(219, 229, 0, .8)';
        case 4:
            return 'rgba(0, 255, 128, .8)';
        case 5:
            return "rgba(255, 0, 0, .8)";
    }
    return "rgba(255, 255, 255, .6)";
}