import { ThemeProvider } from "@emotion/react";
import { Accordion, AccordionDetails, AccordionSummary, Box, CardMedia, FormControl, FormControlLabel, FormGroup, FormLabel, Paper, Stack, Switch, Table, TableBody, TableCell, TableContainer, TableHead, TableRow, TableSortLabel, Typography } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import Controller from "./controller";
import { renderVersionInfo } from "soa/common";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import { TableComponents, TableVirtuoso } from "react-virtuoso";
import { CommonCard } from "interfaces/soa/card-list-extended-json";
import { tran4ds } from "utils/i18n";
import { visuallyHidden } from '@mui/utils';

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
            <ThemeProvider theme={darkTheme}>
                <Box component="section" sx={{ p: 2 }} className="bg-rose-950 rounded">
                    <Stack spacing={2}>
                        {renderVersionInfo(this.controller.settings.version_info)}
                        {this.renderCards()}
                    </Stack>
                </Box>
            </ThemeProvider>
        );
    }

    renderCards() {
        let cards = this.controller.Cards;
        let card_type_names = this.controller.CardTypeNames;
        let card_raritys = this.controller.CardRarityNames;
        let DisplayFields = this.controller.CardTypeFillterDisplayFields;
        let Sortable = this.controller.Sortable;
        const VirtuosoTableComponents: TableComponents<CommonCard> = {
            Scroller: React.forwardRef<HTMLDivElement>((props, ref) => (
                <TableContainer className="bg-rose-800" component={Paper} {...props} ref={ref} />
            )),
            Table: (props) => (
                <Table {...props} sx={{ borderCollapse: 'separate', tableLayout: 'fixed', minWidth: 440 }} />
            ),
            TableHead,
            TableRow: ({ item: _item, ...props }) => <TableRow className="hover:bg-rose-900 hover:ring-4 ring-inset ring-rose-300" {...props} />,
            TableBody: React.forwardRef<HTMLTableSectionElement>((props, ref) => {
                return (
                    <TableBody {...props} ref={ref} />
                )
            }),
        };
        const fixedHeaderContent = () => {
            return (
                <TableRow className="bg-rose-950">
                    <TableCell
                        key="#"
                        variant="head"
                        align='left'
                        sx={{ maxWidth: "132px" }}
                    >
                        #
                    </TableCell>
                    {DisplayFields.map((field) => {
                        return <TableCell
                            variant="head"
                            align='right'
                            sortDirection={this.controller.orderBy == field ? this.controller.order : false}
                        >
                            {Sortable && Sortable.includes(field) ? (
                                <TableSortLabel
                                    active={this.controller.orderBy == field}
                                    direction={this.controller.orderBy == field ? this.controller.order : 'asc'}
                                    onClick={this.controller.onCardSortChanged(field)}
                                >
                                    {tran4ds(`card-list--card-type--${field}`)}
                                    {this.controller.orderBy === field ? (
                                        <Box component="span" sx={visuallyHidden}>
                                            {this.controller.order == 'desc' ? 'sorted descending' : 'sorted ascending'}
                                        </Box>
                                    ) : null}
                                </TableSortLabel>
                            ) : (
                                tran4ds(`card-list--card-type--${field}`)
                            )}
                        </TableCell>
                    })}
                </TableRow>
            );
        }
        const rowContent = (_index: number, card: any) => {
            const content = (
                <React.Fragment>
                    <TableCell align='left'>
                        <a href={card.url}>
                            <Stack spacing={1}>
                                <CardMedia
                                    component="img"
                                    sx={{ width: '100%', maxWidth: "132px" }}
                                    src={card.pic}
                                    alt={card.name}
                                />
                                <Typography className="text-center">{card.name}</Typography>
                            </Stack>
                        </a>
                    </TableCell>
                    {DisplayFields.map((field) => {
                        return <TableCell align='right'>
                            <Typography>{field in card ? card[field] : null}</Typography>
                        </TableCell>
                    })}
                </React.Fragment>
            );
            return content;
        }
        return <Box component="section" sx={{ p: 1 }} className="bg-rose-900 rounded">
            <Stack spacing={1}>
                <Typography component="h4" className="text-xl font-bold">Cards</Typography>
                <Box>
                    <Accordion className="bg-rose-800 rounded">
                        <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                            <Typography>Filter</Typography>
                        </AccordionSummary>
                        <AccordionDetails>
                            <FormControl component="fieldset" fullWidth>
                                <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>
                                    {tran4ds('card-list--filter--card-type')}
                                </FormLabel>
                                <FormGroup row>
                                    {card_type_names.map((n) => {
                                        return <FormControlLabel
                                            control={
                                                <Switch
                                                    checked={this.controller.isCardTypeFilter(n)} onChange={(_, _display) => this.controller.onCardTypeFilterChanged(n, _display)} />
                                            }
                                            label={n} />
                                    })}
                                </FormGroup>
                            </FormControl>
                            <FormControl component="fieldset" fullWidth>
                                <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>
                                    {tran4ds('card-list--filter--card-rarity')}
                                </FormLabel>
                                <FormGroup row>
                                    {card_raritys.map((n) => {
                                        return <FormControlLabel
                                            control={
                                                <Switch
                                                    checked={this.controller.isCardRarityFilter(n)} onChange={(_, _display) => this.controller.onCardRarityFilterChanged(n, _display)} />
                                            }
                                            label={n} />
                                    })}
                                </FormGroup>
                            </FormControl>
                        </AccordionDetails>
                    </Accordion>
                    <Typography component="h5" className="text-sm text-end">results: {cards?.length}</Typography>
                </Box>
                <Box className="bg-rose-800 rounded">
                    <TableVirtuoso
                        style={{ height: 550, width: '100%' }}
                        data={cards}
                        itemContent={rowContent}
                        components={VirtuosoTableComponents}
                        fixedHeaderContent={fixedHeaderContent}
                    />
                </Box>
            </Stack>
        </Box>;
    }
}