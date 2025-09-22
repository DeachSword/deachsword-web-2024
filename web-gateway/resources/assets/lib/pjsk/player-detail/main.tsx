import { Paper, Chip, Stack, ThemeProvider, Grid, Card, CardMedia, Box, Typography, Accordion, AccordionDetails, AccordionSummary, Pagination } from "@mui/material";
import { PlayerMusicResult } from "interfaces/PJSK/player-detail-extended-json";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import { tran4ds } from "utils/i18n";
import Controller from "./controller";
import CustomProfileCard from "./custom-profile-card";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import JsonView from 'react18-json-view'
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
                    <Paper sx={{ p: 2 }}>
                        <h3>自訂卡</h3>
                        <Accordion elevation={3}>
                            <AccordionSummary
                                expandIcon={<ExpandMoreIcon />}
                                aria-controls="panel1a-content"
                            >
                                <Typography>原生</Typography>
                            </AccordionSummary>
                            <AccordionDetails sx={{ maxHeight: 560, overflowY: "auto" }}>
                                <JsonView src={JSON.parse(this.controller.settings.r_userCustomProfileCards ?? "{}")} />
                            </AccordionDetails>
                        </Accordion>
                        <Accordion elevation={3}>
                            <AccordionSummary
                                expandIcon={<ExpandMoreIcon />}
                                aria-controls="panel1a-content"
                            >
                                <Typography>轉譯</Typography>
                            </AccordionSummary>
                            <AccordionDetails sx={{ maxHeight: 560, overflowY: "auto" }}>
                                <JsonView src={this.controller.settings.userCustomProfileCards} />
                            </AccordionDetails>
                        </Accordion>
                        <canvas
                            id="custom_profile"
                            style={{
                                width: '100%'
                            }}></canvas>
                        <Pagination count={this.controller.MaxUserCustomProfileSeq} variant="outlined" shape="rounded" onChange={(_: any, seq: number) => this.controller.SetCustomProfileSeq(seq)} />
                    </Paper>
                    <CustomProfileCard controller={this.controller} />
                    <PrskComments cmts={ this.controller.settings.cmts } api_paths={this.controller.settings.end_point} />
                </Stack>
            </ThemeProvider>
        );
    }

    renderTop10() {
        const controller = this.controller;
        return <Paper sx={{ p: 2 }}>
            <h3>{tran4ds('player-detail--music-top10')} <Chip label={controller.Top10Scores.length} /></h3>
            {this.renderMusicResults(controller.Top10Scores)}
        </Paper>
    }

    renderRecent() {
        const controller = this.controller;
        return <Paper sx={{ p: 2 }}>
            <h3>{tran4ds('player-detail--music-recent')} <Chip label={controller.RecentScores.length} /></h3>
            {this.renderMusicResults(controller.RecentScores)}
        </Paper>
    }

    renderMusicResults(musicResults: PlayerMusicResult[]) {
        const controller = this.controller;
        return <Grid container
            justifyContent="center"
            alignItems="baseline" spacing={{ xs: 1, md: 2 }} sx={{ maxHeight: 560, overflowY: "auto" }}>
            {musicResults.map((musicRes, idx) => {
                let mcd = controller.GetMusicDataById(musicRes.musicId)
                let clearRankIcon = GetMusicRankIcon(musicRes.rank)
                return mcd === undefined ? null : (
                    <Grid size={{ xs:12,lg: idx ==0? 12:6 }}>
                        <Card sx={{
                            display: 'flex',
                            position: 'relative',
                            width: '100%'
                        }}
                            elevation={3}
                        >
                            <Box sx={{ display: 'flex', flexDirection: 'column', width: '65%', p: 2 }}>
                                <Grid
                                    container
                                    justifyContent="center"
                                    alignContent="center"
                                    height={"100%"}
                                >
                                    <Grid size={12}>
                                        <Typography component="div" variant="h5" noWrap gutterBottom sx={{ maxWidth: "100%" }}>
                                            {mcd.name}
                                        </Typography>
                                    </Grid>
                                    <Grid size={12}>
                                        <Typography variant="h3" color="text.secondary" component="div" gutterBottom>
                                            {musicRes.score}
                                        </Typography>
                                    </Grid>
                                    <Grid size={12}>
                                        <Typography variant="caption" color="text.secondary" component="div" gutterBottom align={"right"}>
                                            {musicRes.pp}pp
                                        </Typography>
                                    </Grid>
                                    <Grid size={12}>
                                        <Grid container className="chart-view--chart-clear-info" sx={{
                                            '--diff': GetMusicDiffColor(musicRes.diffType)
                                        }}>
                                            <Grid size={6} className="chart-view--chart-clear-info_lv">
                                                <Typography variant="subtitle2"
                                                    color="text.secondary" component="span" gutterBottom>
                                                    {musicRes.diffLevel}
                                                </Typography>
                                            </Grid>
                                            <Grid size={6} className="chart-view--chart-clear-info_rank">
                                                {musicRes.rank}
                                            </Grid>
                                        </Grid>
                                    </Grid>
                                </Grid>
                            </Box>
                            <CardMedia
                                component="img"
                                sx={{ width: '35%' }}
                                srcSet={mcd.pic}
                                alt={mcd.name}
                            />
                            {clearRankIcon != null ? <img
                                srcSet={clearRankIcon}
                                loading="lazy"
                                style={{
                                    position: 'absolute',
                                    left: '65%',
                                    bottom: '10%',
                                    color: 'rgb(255, 255, 255)',
                                    transform: 'rotate(-15deg)',
                                    width: '35%'
                                }}
                            /> : clearRankIcon}
                        </Card>
                    </Grid>
                )
            })}
        </Grid>
    }
}