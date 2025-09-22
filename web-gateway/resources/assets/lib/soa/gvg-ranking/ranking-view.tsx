
import { Alert, Box, Card, Chip, Collapse, Dialog, DialogContent, Grid, IconButton, Pagination, Paper, Stack, Tab, Table, TableBody, TableCell, TableContainer, TableHead, TableRow, Tabs, Tooltip, Typography } from "@mui/material";
import { TRankingDetail, GuildRankingDetail, MainBattleLog } from "interfaces/soa/api-get-ranking";
import { makeObservable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import Controller, { GetRankingStatus } from "./controller";
import LockIcon from '@mui/icons-material/Lock';
import { tran4ds } from "utils/i18n";
import KeyboardArrowDownIcon from '@mui/icons-material/KeyboardArrowDown';
import KeyboardArrowUpIcon from '@mui/icons-material/KeyboardArrowUp';
import { numberWithCommas } from "utils/common";
import {
    DataGrid, GridColDef
} from '@mui/x-data-grid';

function sortComparator(order: 'asc' | 'desc', orderBy: number, target: TRankingDetail[]) {
    var target_a = Object.values(target[0]),
        target_b = Object.values(target[1]);
    if ([0].includes(orderBy)) return order == 'desc' ? -1 : 1;  // Id
    if (typeof target_a[orderBy] === 'string') {
        let _loc = target_a[orderBy].localeCompare(target_b[orderBy]);
        return order == 'desc' ? -(_loc) : _loc;  // str
    }
    return (target_b[orderBy] - target_a[orderBy]) * (order == 'desc' ? -1 : 1);
}

interface Props {
    controller: Controller
}

@observer
export default class RankingView extends React.Component<Props> {

    private get controller() {
        return this.props.controller;
    }

    constructor(props: Props) {
        super(props);

        makeObservable(this);
    }


    render() {
        return <Box sx={{ width: '100%' }} my={4}>
            {this.controller.CanBeFetchRankings ? this.renderLocked() : this.renderRankingInfo()}
        </Box>
    }

    private renderLocked() {
        return <Card className="text-center p-4">
            <LockIcon sx={{ height: 70, width: 70 }} />
        </Card>
    }

    private renderRankingInfo() {
        let controller = this.controller;
        let status = controller.GetRankingStatus;
        switch (status) {
            case GetRankingStatus.None:
                return <Typography className="text-center">{tran4ds('soa.gvg-rankings--view-status.nil')}</Typography>
            case GetRankingStatus.Get:
                return <Typography className="text-center">{tran4ds('soa.gvg-rankings--view-status.waiting')}</Typography>
            case GetRankingStatus.StdGet:
            case GetRankingStatus.Resp:
                let rankings = controller.state.ranking_data;
                if (rankings === null) {
                    return <Typography className="text-center">{tran4ds('soa.gvg-rankings--view-status.no-data')}</Typography>;
                } else if (rankings.e !== undefined) {
                    return <Typography className="text-center">{tran4ds('soa.gvg-rankings--view-status.failed')}<br />Server response code: {rankings.e.code}, reason: {rankings.e.message}</Typography>;
                }
                const tabs = controller.GetLeagueTabs;
                return (<Box sx={{ width: '100%' }}>
                    <Typography className="text-center" my={4}>{this.getViewStatusTitle(controller.GetRankingCount)}</Typography>

                    <Box sx={{ width: '100%' }} my={4}>
                        <Tabs value={controller.GetRankingViewTabIndex} onChange={(_, v) => controller.onRankingViewTabChanged(v)} centered>
                            {tabs.map((v) => (
                                <Tab label={v} />
                            ))}
                        </Tabs>
                        {this.renderMainBattle()}
                        {this.renderRankingByTab()}
                    </Box>
                    {this.renderGuildRankings()}
                    {this.renderDearSakuraVeif()}
                </Box>);
            default:
                return <Typography className="text-center">{tran4ds('soa.gvg-rankings--view-status.unknown')}</Typography>
        }
    }

    private renderRankingByTab() {
        const controller = this.controller;
        let rankings = controller.state.ranking_data;
        if (rankings === null) return <Typography className="text-center">{tran4ds('soa.gvg-rankings--view-status.no-data')}</Typography>;
        interface rowT {
            id: number;
            gid: number;
            rk: number;
            nm: string;
            pt: number;
            tt: string;
            ld: number;
        }
        var rows: rowT[] = [];
        rankings.rankings!
            .map((row, index) => {
                rows.push({
                    id: index,
                    gid: row.gid,
                    rk: row.ranking,
                    nm: row.name,
                    pt: row.point,
                    tt: row.timeTeam,
                    ld: row.leagueId,
                })
            });

        const columns: GridColDef[] = [
            { field: 'rk', headerName: '#', flex: 0 },
            { field: 'nm', headerName: tran4ds('soa.gvg-rankings--view-tab--heads.name'), flex: 1, minWidth: 150, },
            { field: 'pt', headerName: tran4ds('soa.gvg-rankings--view-tab--heads.pt'), flex: 1, minWidth: 150, },
            { field: 'tt', headerName: tran4ds('soa.gvg-rankings--view-tab--heads.time-team') },
            { field: 'ld', headerName: tran4ds('soa.gvg-rankings--view-tab--heads.league') },
        ];
        return <div style={{ height: '550px', width: '100%' }}>
            <DataGrid rows={rows} columns={columns}
                pagination
                rowCount={controller.GetRankingCount}
                paginationMode="server"
                pageSizeOptions={[50]}
                paginationModel={controller.GetRankingPagination}
                onPaginationModelChange={controller.onRankingPaginationChange}
                onCellClick={(params) => {
                    if (params.field == "nm") {
                        controller.ReqGuildRankings((params.row as rowT).gid)
                    }
                }}
                loading={controller.GetRankingStatus != GetRankingStatus.Resp}
                slots={{
                    pagination: controller.RankingViewPagination,
                }}
            />
        </div>;
    }


    private renderDearSakuraVeif() {
        let controller = this.controller;
        return <Dialog
            fullWidth
            maxWidth={"lg"}
            open={controller.DearSakuraPop}
            onClose={controller.CloseDearSakuraPop}
        >
            <DialogContent>
                <div dangerouslySetInnerHTML={{ __html: tran4ds('soa.gvg-rankings--dear-sakura--desc') }} />
                <br />
                <Alert severity="warning">Any Spam messages will be BANNED!</Alert>
                <br /><iframe src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2FDeachSword.tw%2Fposts%2F1044495579302095&show_text=true&width=552&appId=595986227257647&height=236" width="100%" height="236" style={{ border: 'none', overflow: 'hidden' }} scrolling="no" frameBorder="0" allowTransparency={true} allow="encrypted-media"></iframe><br /><br />
                <iframe src="https://dearsakura.deachsword.com/api2/msg/23" width="100%" height="auto" style={{ border: 'none', overflow: 'hidden', height: '335px' }} scrolling="no" frameBorder="0" allowTransparency={true} allow="encrypted-media"></iframe>
                <iframe src="https://dearsakura.deachsword.com/api2/msg/510" width="100%" height="251" style={{ border: 'none', overflow: 'hidden', height: '251px' }} scrolling="no" frameBorder="0" allowTransparency={true} allow="encrypted-media"></iframe>
                <iframe src="https://dearsakura.deachsword.com/api2/msg/501" width="100%" height="251" style={{ border: 'none', overflow: 'hidden', height: '251px' }} scrolling="no" frameBorder="0" allowTransparency={true} allow="encrypted-media"></iframe>
                <iframe src="https://dearsakura.deachsword.com/api2/msg/525" width="100%" height="268" style={{ border: 'none', overflow: 'hidden', height: '268px' }} scrolling="no" frameBorder="0" allowTransparency={true} allow="encrypted-media"></iframe>
                <br />More post on <a href="https://dearsakura.deachsword.com/message/sinoalice">DearSakura</a>
            </DialogContent>
        </Dialog>;
    }

    private renderGuildRankings() {
        let controller = this.controller;
        let currRankings = controller.CurrGuildRanking?.rankings;
        let emptyRows = 0;
        if (currRankings) {
            emptyRows = Math.max(0, 10 - Object.keys(currRankings).length);
        }
        let status = controller.GetGuildRankingStatus;
        return <Dialog
            fullWidth
            maxWidth={"lg"}
            open={controller.IsGuildRankingReq}
            onClose={controller.CloseGuildRankings}
        >
            <DialogContent>
                {controller.CurrGuildRanking && controller.CurrGuildRanking.rankings ? (<TableContainer component={Paper}>
                    <Table sx={{ minWidth: 650 }} size="small" aria-label="Guild Rankings">
                        <TableHead>
                            <TableRow>
                                <TableCell>#</TableCell>
                                <TableCell align="right">{tran4ds('soa.gvg-rankings--view-tab--heads.name')}</TableCell>
                                <TableCell align="right">{tran4ds('soa.gvg-rankings--view-tab--heads.pt')}</TableCell>
                                <TableCell align="right">{tran4ds('soa.gvg-rankings--view-tab--heads.rk')}</TableCell>
                                <TableCell align="right">{tran4ds('soa.gvg-rankings--view-tab--heads.time-team')}</TableCell>
                                <TableCell align="right">{tran4ds('soa.gvg-rankings--view-tab--heads.league')}</TableCell>
                                <TableCell align="right"></TableCell>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {Object.entries(controller.CurrGuildRanking.rankings).map((row) => (
                                <>
                                    <TableRow
                                        key={row[0]}
                                    >
                                        <TableCell component="th" scope="row">
                                            {row[0]}
                                        </TableCell>
                                        <TableCell align="right">{row[1].name}</TableCell>
                                        <TableCell align="right">{row[1].point}</TableCell>
                                        <TableCell align="right">{row[1].ranking}({row[1].ranking4Term})</TableCell>
                                        <TableCell align="right">{row[1].timeTeam}</TableCell>
                                        <TableCell align="right">{row[1].leagueId}</TableCell>
                                        <TableCell align="right">
                                            {row[1].mainBattleLog ? (<IconButton
                                                aria-label="expand row"
                                                size="small"
                                                onClick={() => controller.switchMainBattleLog(row[1].mainBattleLog!.id)}
                                            >
                                                {controller.isOpenMainBattleLog(row[1].mainBattleLog.id) ? <KeyboardArrowUpIcon /> : <KeyboardArrowDownIcon />}
                                            </IconButton>) : null}
                                        </TableCell>
                                    </TableRow>
                                    {row[1].mainBattleLog ? (<TableRow>
                                        <TableCell style={{ paddingBottom: 0, paddingTop: 0 }} colSpan={7}>
                                            <Collapse in={controller.isOpenMainBattleLog(row[1].mainBattleLog.id)} timeout="auto" unmountOnExit>
                                                <Stack
                                                    direction="row"
                                                    spacing={0}
                                                    justifyContent="space-between"
                                                    alignItems="center"
                                                >
                                                    {this.getMainBattleGuildText(row[1], 4)}
                                                    <Typography>{this.getMainBattleGuildText(row[1], 0)} vs {this.getMainBattleGuildText(row[1], 1)}</Typography>
                                                    <Typography>{this.getMainBattleGuildText(row[1], 2)} vs {this.getMainBattleGuildText(row[1], 3)}</Typography>
                                                    <></>
                                                </Stack>
                                            </Collapse>
                                        </TableCell>
                                    </TableRow>) : null}
                                </>
                            ))}
                            {emptyRows > 0 && (
                                <TableRow style={{ height: 33 * emptyRows }}>
                                    <TableCell colSpan={7} />
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                    <Stack direction="row" justifyContent="center">
                        <Pagination count={controller.GetMaxGuildIdx} page={controller.state.ranking_view.curr_guild_idx} onChange={controller.onGuildRankingsIndexChanged} color="primary" disabled={!controller.CanChangeGuildIdx} />
                    </Stack>
                </TableContainer>) : status == GetRankingStatus.Get ? (<Typography variant="body2" align="center">
                    {tran4ds('soa.gvg-rankings--view-status.waiting')}
                </Typography>) : <Typography variant="body2" align="center">
                    {tran4ds('soa.gvg-rankings--guild--no-data')}
                </Typography>}
            </DialogContent>
        </Dialog>
    }

    private renderMainBattle() {
        let controller = this.controller;
        let maindata = controller.GetMainBattle;
        if (maindata) {
            return <div className="soa--gvg-rankings--mb-pas">
                {maindata.map((MD) => {
                    const draw = MD.totalGuildPointA + MD.totalGuildPointB === 0;
                    const winner = draw ? -1 : MD.totalGuildPointA > MD.totalGuildPointB ? 1 : 0;
                    return <div className="soa--gvg-rankings--mb-pa" data-gvg-winner={winner}>
                        {draw ? <div className="soa--gvg-rankings--mb-pa-d"></div> : <div className="soa--gvg-rankings--mb-pa-b" style={{ "width": this.getGuildScorePercent(MD).toString() + "%" }}></div>}
                        <Grid container className={"soa--gvg-rankings--mb-pa-t" + (draw ? " soa--gvg-rankings--mb-pa-td" : '')}>
                            <Grid textAlign="left" onClick={() => controller.ReqGuildRankings(MD.guildDataIdA)}>
                                <Tooltip title={numberWithCommas(MD.totalGuildPointA) + "Pt"} arrow>
                                    <span>{MD.guildNameA}</span>
                                </Tooltip>
                            </Grid>
                            <Grid textAlign="right" onClick={() => controller.ReqGuildRankings(MD.guildDataIdB)}>
                                <Tooltip title={numberWithCommas(MD.totalGuildPointB) + "Pt"} arrow>
                                    <span>{MD.guildNameB}</span>
                                </Tooltip>
                            </Grid>
                        </Grid>
                    </div>
                })}
            </div>
        }
    }

    onRequestSort(seq: number) {
        const isAsc = this.controller.GetRankingViewOrderBy === seq && this.controller.GetRankingViewSortType === 'asc';
        this.controller.SetRankingViewSortType(isAsc ? 'desc' : 'asc');
        this.controller.SetRankingViewOrderBy(seq);
    }

    getMainBattleGuildText(data: GuildRankingDetail, _for: number) {
        if (data.mainBattleLog) {
            const gid = data.gid;
            let color = "#fff";
            switch (_for) {
                case 0:
                    if (gid === data.mainBattleLog.guildDataIdA) color = "#fc929e";
                    return <span style={{ color: color }}>{data.mainBattleLog.guildNameA}</span>;
                case 1:
                    if (gid === data.mainBattleLog.guildDataIdB) color = "#fc929e";
                    return <span style={{ color: color }}>{data.mainBattleLog.guildNameB}</span>;
                case 2:
                    if (gid === data.mainBattleLog.guildDataIdA) color = "#fc929e";
                    return <span style={{ color: color }}>{data.mainBattleLog.totalGuildPointA}</span>;
                case 3:
                    if (gid === data.mainBattleLog.guildDataIdB) color = "#fc929e";
                    return <span style={{ color: color }}>{data.mainBattleLog.totalGuildPointB}</span>;
                case 4:
                    let color2: 'winner' | 'loser' | 'draw' = "loser";
                    if (data.mainBattleLog.totalGuildPointA === data.mainBattleLog.totalGuildPointB) {
                        color2 = "draw";
                    } else if (gid === data.mainBattleLog.guildDataIdA) {
                        if (data.mainBattleLog.totalGuildPointA > data.mainBattleLog.totalGuildPointB) {
                            color2 = "winner";
                        }
                    } else {
                        if (data.mainBattleLog.totalGuildPointB > data.mainBattleLog.totalGuildPointA) {
                            color2 = "winner";
                        }
                    }
                    return <Chip label={color2.toUpperCase()} size="small" variant={(color2 == "loser" || color2 == 'draw') ? "outlined" : "filled"} color={color2} />;
            }
        }
        return null;
    }

    getViewStatusTitle(len: number) {
        const ti = tran4ds('soa.gvg-rankings--view-status.title');
        var d = ti.split(":len", 2);
        d.splice(1, 0, len.toString());
        if (d.length === 3) {
            return <>
                {d[0]}
                <span className="text-danger">{d[1]}</span>
                {d[2]}
            </>;
        }
        return tran4ds('soa.gvg-rankings--view-status.title', {
            len: len
        });
    }

    getGuildScorePercent(d: MainBattleLog) {
        return (d.totalGuildPointA) / (d.totalGuildPointA + d.totalGuildPointB) * 100;
    }
}