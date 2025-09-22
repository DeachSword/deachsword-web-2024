import { Box,Tab,Table,TableBody,TableCell,TableContainer,TableHead,TableRow,TableSortLabel,Tabs,Typography } from "@mui/material";
import { GetClearRank,GetClearRankColor } from "d4dj/player-detail/chart-clear-view";
import { ChartScore } from "interfaces/d4dj/music-detail-extended-json";
import { observer } from "mobx-react";
import * as React from "react";
import { tran4ds } from "utils/i18n";
import { ChartNameLabel } from "./chart-view";
import Controller from "./controller";

interface Props {
    controller: Controller;
}

function sortComparator(order: 'asc'|'desc',orderBy: number,target: ChartScore[]) {
    var target_a=Object.values(target[0]),
        target_b=Object.values(target[1]);
    if([-1].includes(orderBy)) return order=='desc'? -1:1;  // Id
    if([5,6].includes(orderBy)) {
        let _loc=target_a[orderBy].localeCompare(target_b[orderBy]);
        return order=='desc'? -(_loc):_loc;  // str
    }
    // orderBy -= 1;
    return (target_b[orderBy]-target_a[orderBy])*(order=='desc'? -1:1);
}


@observer
export default class ChartRanking extends React.Component<Props> {

    render() {
        const controller=this.props.controller;
        const heads: [number,string][]=[
            [-1,'#'],
            [5,tran4ds('music-detail--chart-reanking--table-field-player')],
            [1,tran4ds('music-detail--chart-reanking--table-field-score')],
            [4,tran4ds('music-detail--chart-reanking--table-field-clear')],
            [6,tran4ds('music-detail--chart-reanking--table-field-region')],
        ];
        const charts=controller.Charts;
        return (
            <Box>
                <Tabs value={controller.ChartRankingIndex} onChange={this.onIndexChanged}>
                    {charts.map(chart => (
                        <Tab label={ChartNameLabel(chart)} />
                    ))}
                </Tabs>
                {charts.map((chart,index) => (
                    <Box
                        role="tabpanel"
                        hidden={controller.ChartRankingIndex!==index}
                    >
                        {chart.score.length>0? (
                            <TableContainer className="MaxDJPower">
                                <Table stickyHeader>
                                    <TableHead>
                                        <TableRow>
                                            {heads.map((_headCell) => {
                                                const seq=_headCell[0];
                                                const headCell=_headCell[1];
                                                return (<TableCell
                                                    key={seq}
                                                    sortDirection={controller.ChartRankingOrderBy===seq? controller.ChartRankingOrderType:false}
                                                >
                                                    <TableSortLabel
                                                        active={controller.ChartRankingOrderBy===seq}
                                                        direction={controller.ChartRankingOrderBy===seq? controller.ChartRankingOrderType:'asc'}
                                                        onClick={() => {
                                                            this.onRequestSort(seq);
                                                        }}
                                                    >
                                                        {headCell}
                                                    </TableSortLabel>
                                                </TableCell>)
                                            })}
                                        </TableRow>
                                    </TableHead>
                                    <TableBody>
                                        {chart.score.slice().sort((a,b) => sortComparator(controller.ChartRankingOrderType,controller.ChartRankingOrderBy,[a,b]))
                                            // .slice(page * rowsPerPage, page * rowsPerPage + rowsPerPage)
                                            .map((row,index) => {
                                                const rawSeq=chart.score.indexOf(row);
                                                return (
                                                    <TableRow hover>
                                                        <TableCell>#{(rawSeq+1)}</TableCell>
                                                        <TableCell>
                                                            <a href={row.profile}>
                                                                {row.displayName??"(Unknower)"}
                                                            </a>
                                                        </TableCell>
                                                        <TableCell>{row.score}</TableCell>
                                                        <TableCell sx={{ color: GetClearRankColor(row.clearRank) }}>{GetClearRank(row.clearRank)}</TableCell>
                                                        <TableCell>{row.region}</TableCell>
                                                    </TableRow>
                                                )
                                            })}
                                    </TableBody>
                                </Table>
                            </TableContainer>
                        ):(
                            <Typography className="text-center" my={2}>{tran4ds('music-detail--chart-ranking--no-score')}</Typography>
                        )}
                    </Box>
                ))}
            </Box>
        )
    }

    onRequestSort(seq: number) {
        const isAsc=this.props.controller.ChartRankingOrderBy===seq&&this.props.controller.ChartRankingOrderType==='asc';
        this.props.controller.SetChartRankingOrder(isAsc? 'desc':'asc');
        this.props.controller.SetChartRankingOrderBy(seq);
    }

    onIndexChanged=(event: React.SyntheticEvent,newValue: number) => {
        this.props.controller.onChartRankingIndexChanged(newValue);
    };
}