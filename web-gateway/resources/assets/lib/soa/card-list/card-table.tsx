import { Box, Tab, Table, TableBody, TableCell, TableContainer, TableFooter, TableHead, TablePagination, TableRow, TableSortLabel, Tabs } from "@mui/material";
import TablePaginationActions from "@mui/material/TablePagination/TablePaginationActions";
import { CommonCard, WeaponCard } from "interfaces/soa/card-list-extended-json";
import { observer } from "mobx-react";
import * as React from "react";
import Controller from "./controller";

interface Props {
    controller: Controller
}

function sortComparator(order: 'asc' | 'desc', orderBy: number, target: CommonCard[]) {
    var target_a = Object.values(target[0]),
        target_b = Object.values(target[1]);
    if ([-1].includes(orderBy)) return order == 'desc' ? -1 : 1;  // Id
    if ([1].includes(orderBy)) {
        let _loc = target_a[orderBy].localeCompare(target_b[orderBy]);
        return order == 'desc' ? -(_loc) : _loc;  // str
    }
    return (target_b[orderBy] - target_a[orderBy]) * (order == 'desc' ? -1 : 1);
}

@observer
export default class CardTable extends React.Component<Props> {
    cardCache: CommonCard[] = [];

    constructor(props: Props) {
        super(props);

        this.cardCache = this.props.controller.Cards;
    }

    render() {
        const controller = this.props.controller;
        const cards = this.cardCache;
        const cardTypes: [string, number[]][] = [
            ["武器", [1]],
            ["防具", [2]],
            ["夢魘", [3]],
            ["其他", []],
        ];
        const heads: [number, string][] = [
            [0, '#'],
            [1, "名前"],
            [2, "Type"],
        ];
        return <Box sx={{ width: '100%' }} className="ms-4">
            <Tabs value={controller.CardTableCardType} onChange={(_, v) => controller.onCardTableCardTypeChanged(v)} centered>
                {cardTypes.map((v) => (
                    <Tab label={v[0]} />
                ))}
            </Tabs>
            {cardTypes.map((v, index) => {
                let cardByType = cards.filter(
                    _card => v[1].length > 0 ? v[1].includes(_card.type) :
                        !((cardTypes.map((_cardType) => {
                            if (_cardType[1].length > 0) {
                                if (_cardType[1].includes(_card.type)) {
                                    return true;
                                }
                            }
                        })).includes(true))
                );
                return (
                    <TableContainer
                        hidden={controller.CardTableCardType !== index}>
                        <Table size='small'>
                            <TableHead>
                                <TableRow>
                                    {heads.map((_headCell) => {
                                        const seq = _headCell[0];
                                        const headCell = _headCell[1];
                                        return (<TableCell
                                            key={seq}
                                            sortDirection={controller.CardTableOrderBy === seq ? controller.CardTableOrderType : false}
                                        >
                                            <TableSortLabel
                                                active={controller.CardTableOrderBy === seq}
                                                direction={controller.CardTableOrderBy === seq ? controller.CardTableOrderType : 'asc'}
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
                                {cardByType.sort((a, b) => sortComparator(controller.CardTableOrderType, controller.CardTableOrderBy, [a, b]))
                                    .slice(controller.CardTablePage * controller.CardTableRowsPerPage, controller.CardTablePage * controller.CardTableRowsPerPage + controller.CardTableRowsPerPage)
                                    .map((row, index) => {
                                        var row2: WeaponCard | null = null;
                                        switch (row.type) {
                                            case 1:
                                                row2 = row as WeaponCard;
                                                break;
                                        
                                            default:
                                                break;
                                        }
                                        return (
                                            <TableRow hover>
                                                <TableCell>
                                                    <img srcSet={row.pic}
                                                        loading="lazy"
                                                        className="img-fluid" />
                                                </TableCell>
                                                <TableCell>
                                                    {row.name}
                                                </TableCell>
                                                <TableCell>
                                                    {row.type}
                                                </TableCell>
                                                <TableCell>
                                                    { row2 ? row2.atk : '-1'}
                                                </TableCell>
                                            </TableRow>
                                        )
                                    })}
                            </TableBody>
                            <TableFooter>
                                <TableRow>
                                    <TablePagination
                                        rowsPerPageOptions={[5, 10, 25]}
                                        colSpan={3}
                                        count={cardByType.length}
                                        rowsPerPage={controller.CardTableRowsPerPage}
                                        page={controller.CardTablePage}
                                        SelectProps={{
                                            inputProps: {
                                                'aria-label': 'rows per page',
                                            },
                                        }}
                                        onPageChange={(_, page) => controller.onCardTablePageChanged(page)}
                                        onRowsPerPageChange={(event) => controller.onCardTableRowsPerPageChanged(parseInt(event.target.value, 10))}
                                        ActionsComponent={TablePaginationActions}
                                    />
                                </TableRow>
                            </TableFooter>
                        </Table>
                    </TableContainer>
                )
            })}
        </Box>;
    }

    onRequestSort(seq: number) {
        const isAsc = this.props.controller.CardTableOrderBy === seq && this.props.controller.CardTableOrderType === 'asc';
        this.props.controller.SetCardTableOrder(isAsc ? 'desc' : 'asc');
        this.props.controller.SetCardTableOrderBy(seq);
    }

    sortCard() {
        cardByType.sort((a, b) => sortComparator(controller.CardTableOrderType, controller.CardTableOrderBy, [a, b]))
    }
}