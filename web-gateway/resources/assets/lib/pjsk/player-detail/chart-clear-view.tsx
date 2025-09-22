import { Accordion, AccordionDetails, AccordionSummary, Box, Card, CardContent, CardMedia, Divider, FormControl, FormControlLabel, FormLabel, Grid, Radio, RadioGroup, Stack, Typography } from "@mui/material";
import { observer } from "mobx-react";
import React from 'react';
import { tran4ds } from "utils/i18n";
import Controller, { ChartViewDiffType, ChartViewFilterType } from "./controller";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import { Chart as ChartJS, ArcElement, Tooltip, Legend, Title } from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import { MusicDiffType, MusicRank } from "interfaces/PJSK/player-detail-extended-json";
ChartJS.register(ArcElement, Title, Tooltip, Legend, ChartDataLabels);

interface Props {
    controller: Controller
}

@observer
export default class ChartClearView extends React.Component<Props> {

    render() {
        const controller = this.props.controller;
        const apRes = controller.ApScores;
        const fcRes = controller.FcScores;
        const clearRes = controller.ClearScores;
        const musicCharts = [...apRes, ...fcRes, ...clearRes];
        const fms = controller.FilterMusics;
        const GroupByMusic = controller.GroupByMusic(fms);
        return musicCharts.length > 0 ? (<Grid container spacing={{ xs: 1, md: 2 }} columns={{ xs: 1, lg: 2 }}>
            <Grid size={1}>
                <Card elevation={3}>
                    <CardContent>
                        <Grid
                            container
                            direction={"column"}
                            spacing={1}
                        >
                            <Grid size={12}>
                                <Typography variant="h5">
                                    {tran4ds('chart-clear-view--ap-count')}
                                </Typography>
                            </Grid>
                            <Grid size={12}>
                                <Typography variant="h3" component={"div"}>
                                    {apRes.length}
                                </Typography>
                            </Grid>
                        </Grid>
                    </CardContent>
                </Card>
            </Grid>
            <Grid size={1}>
                <Card elevation={3}>
                    <CardContent>
                        <Grid
                            container
                            direction={"column"}
                            spacing={1}
                        >
                            <Grid size={12}>
                                <Typography variant="h5">
                                    {tran4ds('chart-clear-view--fc-count')}
                                </Typography>
                            </Grid>
                            <Grid size={12}>
                                <Typography variant="h3" component={"div"}>
                                    {fcRes.length}
                                </Typography>
                            </Grid>
                        </Grid>
                    </CardContent>
                </Card>
            </Grid>
            <Grid size={{ xs: 1,lg: 2 }}>
                <Card elevation={3}>
                    <CardContent>
                        <Grid
                            container
                            direction={"column"}
                            spacing={1}
                        >
                            <Grid size={12}>
                                <Typography variant="h5">
                                    {tran4ds('chart-clear-view--clear-count')}
                                </Typography>
                            </Grid>
                            <Grid size={12}>
                                <Typography variant="h3" component={"div"}>
                                    {musicCharts.length}
                                </Typography>
                            </Grid>
                        </Grid>
                    </CardContent>
                </Card>
            </Grid>
            <Grid size={{ xs: 1,lg: 2 }}>
                <Accordion /*TransitionProps={{ unmountOnExit: true }}*/ elevation={3}>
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
                                <FormControlLabel value={ChartViewFilterType.FC} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--fc')} />
                                <FormControlLabel value={ChartViewFilterType.AP} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--ap')} />
                                <FormControlLabel value={ChartViewFilterType.NOT_FC} control={<Radio />} label={tran4ds('chart-clear-view--rank-type--not-fc')} />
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
                                <FormControlLabel value={ChartViewDiffType.EZ} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--EZ')} />
                                <FormControlLabel value={ChartViewDiffType.NM} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--NM')} />
                                <FormControlLabel value={ChartViewDiffType.HR} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--HR')} />
                                <FormControlLabel value={ChartViewDiffType.EX} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--EX')} />
                                <FormControlLabel value={ChartViewDiffType.MA} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--MA')} />
                                <Divider light orientation="vertical" flexItem />
                                <FormControlLabel value={ChartViewDiffType.S} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--S')} />
                                <Divider light orientation="vertical" flexItem />
                                <FormControlLabel value={ChartViewDiffType.SH} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--SH')} />
                                <FormControlLabel value={ChartViewDiffType.SSH} control={<Radio />} label={tran4ds('chart-clear-view--diff-type--SSH')} />
                            </RadioGroup>
                        </FormControl>
                    </AccordionDetails>
                </Accordion>
                <Card elevation={3} sx={{ p: 2, pt: 0, height: 560, overflowY: "auto" }}>
                    <div className="text-muted text-end">{tran4ds('card_filter-tool_result-count')}: {Object.keys(GroupByMusic).length}</div>
                    <Grid container
                        justifyContent="center"
                        alignItems="stretch"
                        spacing={{ xs: 1, md: 2 }}
                    >
                        {Object.keys(GroupByMusic).map((_musicId) => {
                            const musicId: number = +_musicId;
                            let groupByRes = GroupByMusic[musicId];
                            let mcd = controller.GetMusicDataById(musicId)
                            let groupByDataList = [groupByRes.EZ, groupByRes.NM, groupByRes.HR, groupByRes.EX, groupByRes.MA];
                            if (controller.ChartViewFilterDiff !== ChartViewDiffType.None) {
                                switch (controller.ChartViewFilterDiff) {
                                    case ChartViewDiffType.EZ:
                                        groupByDataList = [groupByRes.EZ];
                                        break;
                                    case ChartViewDiffType.NM:
                                        groupByDataList = [groupByRes.NM];
                                        break;
                                    case ChartViewDiffType.HR:
                                        groupByDataList = [groupByRes.HR];
                                        break;
                                    case ChartViewDiffType.EX:
                                        groupByDataList = [groupByRes.EX];
                                        break;
                                    case ChartViewDiffType.MA:
                                        groupByDataList = [groupByRes.MA];
                                        break;
                                    case ChartViewDiffType.S:
                                        groupByDataList = [groupByRes.EZ, groupByRes.NM, groupByRes.HR];
                                        break;
                                    case ChartViewDiffType.SS:
                                        groupByDataList = [groupByRes.HR, groupByRes.EX, groupByRes.MA];
                                        break;
                                    case ChartViewDiffType.SH:
                                        groupByDataList = [groupByRes.HR, groupByRes.EX];
                                        break;
                                    case ChartViewDiffType.SSH:
                                        groupByDataList = [groupByRes.EX, groupByRes.MA];
                                        break;
                                    default:
                                        break;
                                }
                                /*
                                for (let index = 0, ci = -1; index < groupByDataList.length; index++) {
                                    const musicRes = groupByDataList[index];
                                    if (musicRes !== undefined && groupByRes.SETTING?.FilterInc.includes(musicRes.id)) {
                                        ci++;
                                    }
                                    if (ci !== index) return;
                                }*/
                            }
                            return mcd === undefined ? null : (
                                <Grid size={{ xs: 12,lg: 6 }}>
                                    <Card sx={{
                                        display: 'flex',
                                        position: 'relative',
                                        width: '100%',
                                        height: '100%'
                                    }}
                                        elevation={6}
                                    >
                                        <Box sx={{ display: 'flex', flexDirection: 'column', width: '65%', p: 2 }}>
                                            <Stack
                                                spacing={1}
                                                height={"100%"}
                                            >
                                                <Typography component="div" variant="h5" noWrap gutterBottom sx={{ maxWidth: "100%" }}>
                                                    {mcd.name}
                                                </Typography>
                                                {
                                                    groupByDataList.map((musicRes) => {
                                                        if (musicRes === undefined) {
                                                            return <Typography variant="subtitle2"
                                                                color="text.secondary" component="span" gutterBottom>
                                                                うみなおし
                                                            </Typography>
                                                        }
                                                        return <div>
                                                            <Grid container className="chart-view--chart-clear-info" sx={{
                                                                '--diff': GetMusicDiffColor(musicRes.diffType)
                                                            }} spacing={0}>
                                                                <Grid size={6} className="chart-view--chart-clear-info_lv">
                                                                    <Typography variant="subtitle2"
                                                                        color="text.secondary" component="span" gutterBottom>
                                                                        {musicRes.diffLevel}
                                                                    </Typography>
                                                                </Grid>
                                                                <Grid size={6} className="chart-view--chart-clear-info_rank">
                                                                    <Typography variant="subtitle2"
                                                                        color={groupByRes.SETTING?.FilterInc.includes(musicRes.id) ? "rgb(179 255 102)" : groupByRes.SETTING?.FilterExc.includes(musicRes.id) ? "rgb(255 102 171)" : "text.secondary"} component="span" gutterBottom>
                                                                        {musicRes.rank}
                                                                    </Typography>
                                                                </Grid>
                                                            </Grid>
                                                        </div>
                                                    })
                                                }
                                            </Stack>
                                        </Box>
                                        <CardMedia
                                            component="img"
                                            sx={{ width: '35%' }}
                                            srcSet={mcd.pic}
                                            alt={mcd.name}
                                            loading="lazy"
                                        />
                                    </Card>
                                </Grid>
                            )
                        })}
                    </Grid>
                </Card>
            </Grid>
        </Grid>) : (
            <Typography className="text-center" my={2}>{tran4ds('chart-clear-view--no-data')}</Typography>
        )
    }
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

export function GetMusicDiffColor(rank: MusicDiffType) {
    switch (rank) {
        case MusicDiffType.MA:
            return "rgb(186 51 237)";
        case MusicDiffType.EX:
            return "rgb(237 67 101)";
        case MusicDiffType.HR:
            return 'rgb(207 166 82)';
        case MusicDiffType.NM:
            return 'rgb(51 187 238)';
        case MusicDiffType.EZ:
            return 'rgb(101 220 16)';
    }
    return "rgba(255, 255, 255, .6)";
}

export function GetMusicRankIcon(rank: MusicRank) {
    switch (rank) {
        case MusicRank.FP:
            return "/db/pjsk/images/ab/_/AllPerfect.png";
        case MusicRank.FC:
            return "/db/pjsk/images/ab/_/fullcombo.png";
    }
    return null;
}