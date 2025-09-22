import { Alert,Backdrop,Box,Button,Card,CardActionArea,CardActions,CardContent,CardMedia,Chip,CircularProgress,Grid,Icon,Rating,Stack,Step,StepButton,Stepper,ThemeProvider,Tooltip,Typography } from "@mui/material";
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { checkIsLogin,darkTheme } from "utils/common";
import Controller from "./controller";
import FavoriteIcon from '@mui/icons-material/Favorite';
import FavoriteBorderIcon from '@mui/icons-material/FavoriteBorder';
import { color } from "d3";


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
            <ThemeProvider theme={darkTheme}>
                <Stack spacing={2} className="SekaiWorlds" component={"section"}>
                    <Stack spacing={1} className="SekaiWorld" component={"section"}>
                        {this.renderWaveState()}
                        {this.renderWaves()}
                        {this.renderWaveData()}
                    </Stack>
                </Stack>
                <Backdrop
                    sx={(theme) => ({ color: '#fff',zIndex: theme.zIndex.drawer+1,flexDirection: "column" })}
                    open={this.controller.IsDoingApi}
                >
                    <Typography variant="subtitle2" gutterBottom>
                        處理中, 請稍後
                    </Typography>
                    <CircularProgress color="inherit" />
                </Backdrop>
            </ThemeProvider>
        );
    }

    renderWaves() {
        return <Box sx={{ width: '100%' }}>
            <Stepper nonLinear activeStep={this.controller.CurrWaveSeq}>
                {this.controller.SSWaveDatas.map((ssw,index) => (
                    <Step key={ssw.name} completed={this.controller.CheckSSWaveKilledMax(ssw.sswid)}>
                        <StepButton color="inherit" onClick={() => this.controller.StepToWave(index)}>
                            {ssw.name}
                        </StepButton>
                    </Step>
                ))}
            </Stepper>
        </Box>
    }

    renderWaveState() {
        const state=this.controller.SState;
        if(state==0) {
            return <Alert variant="outlined" severity="warning">
                此投票尚未開始
            </Alert>;
        } else if(state==1) {
            if(checkIsLogin()) {
                return null;
            }
            return <Alert variant="outlined" severity="info">
                投票正在進行中! 登入後即可參與
            </Alert>;
        }
        return <Alert variant="outlined" severity="info">
            此投票已結束
        </Alert>;
    }

    renderWaveData() {
        if(this.controller.SSWaveDatas.length==0) {
            return null;
        }
        return <section className="SekaiWorld">
            <h3>{this.controller.CurrWaveData.name}</h3>
            <p style={{ whiteSpace: 'pre-line' }}>{this.controller.CurrWaveData.desc}</p>
            <Box sx={{ textAlign: 'end' }}>
                <Tooltip title={"最多"+this.controller.CurrWaveData.max_kills+"次"} arrow placement="top">
                    <span>
                        <Rating
                            name="half-rating"
                            defaultValue={0}
                            readOnly
                            icon={<FavoriteIcon fontSize="inherit" color="error" />}
                            emptyIcon={<FavoriteBorderIcon fontSize="inherit" />}
                            max={this.controller.CurrWaveData.max_kills}
                            value={this.controller.CurrSSEenemyKilleds.length}
                        />
                    </span>
                </Tooltip>
            </Box>
            <Grid
                container
                direction="row"
                sx={{
                    justifyContent: "space-evenly",
                    alignItems: "stretch",
                }}
                spacing={{ xs: 1,md: 2 }} columns={{ xs: 2,md: 3,xl: 4 }}
            >
                {this.renderEnemys()}
            </Grid>
        </section>;
    }

    renderEnemys() {
        return this.controller.CurrEnemyDatas.map((ssenemy) => {
            return <Grid size={1}>
                <Card sx={{
                    display: "flex",
                    flexDirection: "column",
                    height: "100%"
                }}>
                    <CardActionArea sx={{ flexGrow: 1 }} >
                        <CardMedia
                            component="img"
                            image={ssenemy.pic}
                            alt={ssenemy.name}
                            loading="lazy"
                        />
                        <CardContent>
                            <Typography gutterBottom variant="h6" component="div" noWrap={true}>
                                {ssenemy.refs? <a href={ssenemy.refs}>{ssenemy.name}</a>:ssenemy.name}
                            </Typography>
                            <Typography variant="body2" sx={{ color: 'text.secondary',whiteSpace: 'pre-line' }}>
                                {ssenemy.desc}
                            </Typography>
                        </CardContent>
                    </CardActionArea>
                    <CardActions sx={{ justifyContent: "flex-end" }}>
                        {this.controller.IsEnded? (
                            <Box sx={{ flex: 1 }}>
                                <Chip color="primary" size="small" icon={(ssenemy.dummy_rank??999)<=3? (<Icon baseClassName="fas" className="fa-solid fa-crown" fontSize="inherit" color="inherit" sx={{ color: (ssenemy.dummy_rank==1? "gold":(ssenemy.dummy_rank==2? "silver":(ssenemy.dummy_rank==3? "chocolate":"unset"))) }} />):undefined} label={"#"+ssenemy.dummy_rank} />
                            </Box>):null}
                        {checkIsLogin()? (
                            <Tooltip title={this.controller.IsOpened? (!this.controller.SSEnemyKilleds.includes(ssenemy.sseid)&&this.controller.IsKilledMax? "已達上限":null):null} arrow>
                                <span>
                                    <Button
                                        size="small"
                                        color="primary"
                                        variant="outlined"
                                        loading={this.controller.IsDoingApi}
                                        onClick={() => this.controller.onSSEnemyEncountered(ssenemy.sseid)}
                                        disabled={!this.controller.IsOpened||!this.controller.SSEnemyKilleds.includes(ssenemy.sseid)&&this.controller.IsKilledMax}
                                        startIcon={this.controller.IsEnded? (this.controller.SSEnemyKilleds.includes(ssenemy.sseid)? <FavoriteIcon fontSize="inherit" color="error" />:<FavoriteBorderIcon fontSize="inherit" />):null}>
                                        {this.controller.IsEnded? ssenemy.sse_killed_total:(this.controller.SSEnemyKilleds.includes(ssenemy.sseid)? <FavoriteIcon fontSize="inherit" color="error" />:<FavoriteBorderIcon fontSize="inherit" />)}
                                    </Button>
                                </span>
                            </Tooltip>):null}
                    </CardActions>
                </Card>
            </Grid>;
        });
    }
}