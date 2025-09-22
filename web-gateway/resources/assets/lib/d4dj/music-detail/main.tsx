import { Alert,Box,Button,Grid,List,ListItem,ListItemText,Skeleton,Stack,TextField,ThemeProvider } from "@mui/material";
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { checkIsLogin,darkTheme } from "utils/common";
import Controller from "./controller";
import ChartView from "./chart-view";
import { tran4ds } from "utils/i18n";
import ChartRanking from "./chart-ranking";
import TimeWithTooltip from "components/common/time-with-tooltip";
import moment from "moment";
import { d4Time } from "utils/d4dj";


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
        const music=this.controller.Music;
        return (
            <ThemeProvider theme={darkTheme}>
                <Stack spacing={2} className="D4FLOW">
                    <Grid container
                        direction="row"
                        justifyContent="space-between"
                        alignItems="center"
                        spacing={2}
                        sx={{
                            maxWidth: '100%'
                        }}
                    >
                        <Grid size={{ xs: 6,lg: 4 }}>
                            <img
                                srcSet={music.pic}
                                loading="lazy"
                                className="img-fluid" />
                        </Grid>
                        <Grid size={{ xs: 6,lg: 8 }}>
                            <List
                                sx={{ width: '100%' }}
                            >
                                <ListItem disablePadding>
                                    <ListItemText primary={tran4ds('music-detail--chart-info.title')} secondary={music.name} />
                                </ListItem>
                                <ListItem disablePadding>
                                    <ListItemText primary={tran4ds('music-detail--chart-info.lyrist')} secondary={music.lyrist} />
                                </ListItem>
                                <ListItem disablePadding>
                                    <ListItemText primary={tran4ds('music-detail--chart-info.composer')} secondary={music.composer} />
                                </ListItem>
                                <ListItem disablePadding>
                                    <ListItemText primary={tran4ds('music-detail--chart-info.arranger')} secondary={music.arranger} />
                                </ListItem>
                                <ListItem disablePadding>
                                    <ListItemText primary="BPM" secondary={music.bpm} />
                                </ListItem>
                                <ListItem disablePadding>
                                    <ListItemText primary={tran4ds('music-detail--chart-info.date.start')} secondary={<strong><TimeWithTooltip dateTime={d4Time(music.startDate)} format="lll" /></strong>} />
                                </ListItem>
                                {moment().isAfter(d4Time(music.endDate))?
                                    <ListItem disablePadding>
                                        <ListItemText primary={tran4ds('music-detail--chart-info.date.end')} secondary={<strong><TimeWithTooltip dateTime={d4Time(music.endDate)} format="lll" /></strong>} />
                                    </ListItem>:null}
                            </List>
                        </Grid>
                    </Grid>
                    <ChartView controller={this.controller} />
                    <Box component="section" sx={{ flexGrow: 1 }}>
                        <Grid container
                            direction="row"
                            justifyContent="space-between"
                            alignItems="center"
                            spacing={2}
                        >
                            <Grid size={checkIsLogin()? 6:12}>
                                {tran4ds('music-detail--chart-audio--preview-title')}
                                {music.audioEnable? (
                                    <div>
                                        <Button variant="contained" className="music-detail__audio js-audio--player js-audio--play" data-audio-url={music.preview_url}>
                                            <span className="play-button"></span>
                                            <div className="music-detail__audio--elapsed-bar"></div>
                                        </Button>
                                    </div>):(
                                    <Skeleton variant="rectangular" width="100%" height={32} />)}
                            </Grid>
                            <Grid size={checkIsLogin()? 6:12}>
                                {tran4ds('music-detail--chart-audio--full-title')}
                                {music.audioEnable&&music.full_url? (
                                    <div>
                                        <Button variant="contained" className="music-detail__audio js-audio--player js-audio--play" data-audio-url={music.full_url}>
                                            <span className="play-button"></span>
                                            <div className="music-detail__audio--elapsed-bar"></div>
                                        </Button>
                                    </div>):checkIsLogin()? (
                                        <Skeleton variant="rectangular" width="100%" height={32} />):(
                                    <Alert severity="info" action={<Button variant="contained" href="/serverbot/sso"
                                    >Login</Button>}>
                                        {tran4ds('msg-need_login')}

                                    </Alert>)}
                            </Grid>
                            <Grid size={12}>
                                {music.hca_key? (
                                    <TextField
                                        fullWidth
                                        disabled
                                        label="HCA Key"
                                        defaultValue={music.hca_key}
                                    />):<TextField
                                    fullWidth
                                    disabled
                                    label="HCA Key"
                                    defaultValue="-"
                                />}
                            </Grid>
                        </Grid>
                    </Box>
                    <section className="D4YT">
                        <h3>{tran4ds('music-detail--yt-refs--title')}</h3>
                        {this.controller.YouTubeRefs? <div className="D4LIST">{Object.entries(this.controller.YouTubeRefs).map(([k,v]) => {
                            return <div className="D4COL">
                                <div className="D4DIFF">
                                    {k}
                                </div>
                                <a href={v} className="D4LINK" target="_blank">
                                    <i className="fa-brands fa-youtube"></i>
                                </a>
                            </div>
                        })}</div>:<div className="D4NODATA">{tran4ds('music-detail--yt-refs--no-data')}</div>}
                    </section>
                    <section className="D4MusicClearCount">
                        <h3>{tran4ds('music-detail--clear-count--title')}</h3>
                        {this.controller.ClearInfo? <div className="D4LIST">
                            <div className="D4TotalCount">
                                <h4 className="D4Title">{tran4ds('music-detail--clear-count--total.title')}</h4>
                                <div className="D4Count">{this.controller.ClearInfo.total_count}</div>
                            </div>
                            <div className="D4AGCount">
                                <h4 className="D4Title">{tran4ds('music-detail--clear-count--ag.title')}</h4>
                                <div className="D4Count">{this.controller.ClearInfo.ag_count}</div>
                            </div>
                            <div className="D4APCount">
                                <h4 className="D4Title">{tran4ds('music-detail--clear-count--ap.title')}</h4>
                                <div className="D4Count">{this.controller.ClearInfo.ap_count}</div>
                            </div>
                        </div>:<div className="D4NODATA">{tran4ds('music-detail--clear-count--no-data')}</div>}
                    </section>
                    <section>
                        <h3>{tran4ds('music-detail--chart-reanking-title')}</h3>
                        <ChartRanking controller={this.controller} />
                    </section>
                </Stack>
            </ThemeProvider>
        );
    }
}