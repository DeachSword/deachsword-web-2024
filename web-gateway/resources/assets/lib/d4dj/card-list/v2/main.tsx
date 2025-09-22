
import { Accordion, AccordionDetails, AccordionSummary, Avatar, Box, Checkbox, FormControl, FormControlLabel, FormGroup, FormLabel, Grid, Paper, Stack, styled, Switch, Table, TableBody, TableCell, TableContainer, TableHead, TableRow, TableSortLabel, ThemeProvider, Tooltip, Typography } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import Controller from "./controller";
import { CardV2 } from "interfaces/d4dj/card-list-extended-json";
import { tran4ds } from "utils/i18n";
import { TableComponents, TableVirtuoso } from "react-virtuoso";
import { visuallyHidden } from '@mui/utils';
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';


interface Props {
    container: HTMLElement;
    newBody: HTMLElement;
}

interface RowProps {
    index: number;
    card: CardV2;
    ins: Controller;
}

export const Typography4CardAbility = styled(Typography)(({ }) => ({
    [`&.Heart`]: {
        color: '#ff6e6e',
    },
    [`&.Technical`]: {
        color: '#3d5ab9',
    },
    [`&.Physical`]: {
        color: '#a9a93a',
    },
    [`&.Total`]: {
        color: '#4f9bb5',
    }
}));

const abilitieSets: [string, string, string][] = [
    ['Heart', "/db/d4dj/images/ab/_/Icon_Status_Heart.png", "invert(48%) sepia(39%) saturate(1856%) hue-rotate(324deg) brightness(120%) contrast(103%);"],
    ['Technical', "/db/d4dj/images/ab/_/Icon_Status_Technique.png", "invert(33%) sepia(8%) saturate(6329%) hue-rotate(194deg) brightness(102%) contrast(94%);"],
    ['Physical', "/db/d4dj/images/ab/_/Icon_Status_Physical.png", "invert(74%) sepia(23%) saturate(1152%) hue-rotate(19deg) brightness(86%) contrast(79%);"],
    ['Total', "/db/d4dj/images/ab/_/Icon_Status_Total.png", "invert(58%) sepia(51%) saturate(396%) hue-rotate(149deg) brightness(86%) contrast(93%);"]
]

const EffectOnRowRender = ({ index, card, ins }: RowProps) => {
    React.useEffect(() => {
        ins.lazy.update();
    }, [index]);

    return null;
};

const StyledTableRow = styled(TableRow)(({ theme }) => ({
    '&:hover': {
        backgroundColor: "#f05c8f",
    },
    '&': {
        backgroundColor: "#de4577",
    },
    '&:last-child td, &:last-child th': {
        border: 0,
    },
}));

@observer
export default class Main extends React.Component<Props> {
    @observable private controller: Controller;

    constructor(props: Props) {
        super(props);

        this.controller = new Controller(this.props.container, this.props.newBody);

        makeObservable(this);
    }

    render() {
        return <ThemeProvider theme={darkTheme}>
            <Stack spacing={2}>
                {this.renderNewCards()}
                {this.renderCards()}
            </Stack>
        </ThemeProvider>
    }

    renderNewCards() {
        let cards = this.controller.newlyCards
        const render = (<Grid container spacing={2} alignItems="stretch">
            {cards.map((card) => {
                const topAbility = card.mp.indexOf(Math.max(...card.mp));
                const othAbility = [0, 1, 2].filter(x => x != topAbility);
                return (<Grid size={{ xs: 6, md: 4, lg: 3 }}>
                    <Paper elevation={3} variant="outlined" sx={{
                        height: "100%"
                    }}>
                        <Grid container direction="column" spacing={1} p={2}>
                            <Grid dangerouslySetInnerHTML={{ "__html": card.ic }}
                                className="d-flex justify-content-center">
                            </Grid>
                            <Grid container>
                                <Grid size={12}>
                                    <Typography variant="h6" component="div" textAlign="center">
                                        {this.controller.getCardName(card)}
                                    </Typography>
                                </Grid>
                                <Grid size={12} container direction="column">
                                    <Grid
                                        container
                                        justifyContent="center"
                                        alignItems="center"
                                        spacing={2}
                                    >
                                        <Grid size={1}
                                            container
                                            justifyContent="flex-end"
                                            alignItems="center">
                                            <Grid>
                                                <Avatar
                                                    srcSet={abilitieSets[topAbility][1] ?? ""}
                                                    sx={{
                                                        filter: abilitieSets[topAbility][2], width: "2.5rem", height: "auto",
                                                        borderRadius: 0,
                                                    }} />
                                            </Grid>
                                        </Grid>
                                        <Grid size={1}>
                                            <Typography4CardAbility
                                                className={abilitieSets[topAbility][0]}
                                                variant="h5">{card.mp[topAbility]}</Typography4CardAbility>
                                        </Grid>
                                    </Grid>
                                    {othAbility.map((oa) => {
                                        return (
                                            <Grid container direction="column">
                                                <Grid
                                                    container
                                                    justifyContent="center"
                                                    alignItems="center"
                                                    spacing={2}
                                                >
                                                    <Grid size={1}
                                                        container
                                                        justifyContent="flex-end"
                                                        alignItems="center">
                                                        <Grid>
                                                            <Avatar
                                                                srcSet={abilitieSets[oa][1] ?? ""}
                                                                sx={{
                                                                    filter: abilitieSets[oa][2], width: "1.25rem", height: "auto",
                                                                    mr: ".65rem",
                                                                    borderRadius: 0,
                                                                }} />
                                                        </Grid>
                                                    </Grid>
                                                    <Grid size={1}>
                                                        <Typography4CardAbility
                                                            className={abilitieSets[oa][0]}>{card.mp[oa]}</Typography4CardAbility>
                                                    </Grid>
                                                </Grid>
                                            </Grid>
                                        )
                                    })}
                                </Grid>
                            </Grid>
                        </Grid>
                    </Paper>
                </Grid>
                );
            })}
        </Grid>);
        return <Paper>
            <Box m={2}>
                <Typography variant="h3" mb={2}>{tran4ds('card-list--new-cards')}</Typography>
                {cards.length > 0 ? render : <Typography variant="subtitle1" component="div" textAlign="center">{tran4ds('card-list_no-data')}</Typography>}
            </Box>
        </Paper>
    }

    renderFilterTool() {
        const characterFilter = (<Accordion TransitionProps={{ unmountOnExit: true }} elevation={3}>
            <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                <Typography>{tran4ds('card_filter-tool_settings-chara')}</Typography>
            </AccordionSummary>
            <AccordionDetails>
                <FormControl component="fieldset" fullWidth>
                    <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>{tran4ds('card_filter-tool_filter_chara')}</FormLabel>
                    <FormGroup row>
                        {Object.keys(this.controller.characters).map((ch) => {
                            const chi: number = +ch,
                                cv = this.controller.characters[chi];
                            return (<FormControlLabel
                                control={
                                    <Switch
                                        checked={this.controller.isCharacterFilter(chi)} onChange={(_, _display) => this.controller.onCharacterFilterChanged(chi, _display)} />
                                }
                                label={cv.nm} />)
                        })}
                    </FormGroup>
                </FormControl>
            </AccordionDetails>
        </Accordion>);
        return (
            <React.Fragment>
                <Accordion TransitionProps={{ unmountOnExit: true }} elevation={3}>
                    <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                        <Typography>{tran4ds('card_filter-tool_settings-filter')}</Typography>
                    </AccordionSummary>
                    <AccordionDetails>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>{tran4ds('card_filter-tool_filter_rarity')}</FormLabel>
                            <FormGroup row>
                                {Object.keys(this.controller.raritys).map((rk) => {
                                    const rki: number = +rk,
                                        rv = this.controller.raritys[rki];
                                    return (<FormControlLabel
                                        control={
                                            <Switch
                                                checked={this.controller.isRarityFilter(rki)} onChange={(_, _display) => this.controller.onRarityFilterChanged(rki, _display)} />
                                        }
                                        label={rv.nm} />)
                                })}
                            </FormGroup>
                        </FormControl>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>{tran4ds('card_filter-tool_filter_type')}</FormLabel>
                            <FormGroup row>
                                {Object.keys(this.controller.attributes).map((ch) => {
                                    const chi: number = +ch,
                                        cv = this.controller.attributes[chi];
                                    return (<FormControlLabel
                                        control={
                                            <Switch
                                                checked={this.controller.isAttributeFilter(chi)} onChange={(_, _display) => this.controller.onAttributeFilterChanged(chi, _display)} />
                                        }
                                        label={cv.na} />)
                                })}
                            </FormGroup>
                        </FormControl>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>{tran4ds('card_filter-tool_filter_djset')}</FormLabel>
                            <FormGroup row>
                                {Object.keys(this.controller.units).map((ch) => {
                                    const chi: number = +ch,
                                        cv = this.controller.units[chi];
                                    return (<FormControlLabel
                                        control={
                                            <Switch
                                                checked={this.controller.isUnitFilter(chi)} onChange={(_, _display) => this.controller.onUnitFilterChanged(chi, _display)} />
                                        }
                                        label={cv.na} />)
                                })}
                            </FormGroup>
                        </FormControl>
                        <FormControl component="fieldset" fullWidth>
                            <FormGroup row>
                                <FormControlLabel
                                    control={
                                        <Checkbox
                                            checked={this.controller.isShowHidden}
                                            onChange={(_, _display) => this.controller.onShowHiddenChanged(_display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_show-hidden')} />
                            </FormGroup>
                        </FormControl>
                    </AccordionDetails>
                </Accordion>
                {characterFilter}
            </React.Fragment>
        );
    }

    renderCards() {
        let cards = this.controller.filterCards

        const VirtuosoTableComponents: TableComponents<CardV2> = {
            Scroller: React.forwardRef<HTMLDivElement>((props, ref) => (
                <TableContainer component={Paper} {...props} ref={ref} />
            )),
            Table: (props) => (
                <Table {...props} sx={{ borderCollapse: 'separate', tableLayout: 'fixed', minWidth: 760 }} />
            ),
            TableHead,
            TableRow: ({ item: _item, ...props }) => <StyledTableRow {...props} />,
            TableBody: React.forwardRef<HTMLTableSectionElement>((props, ref) => {
                return (
                    <TableBody {...props} ref={ref} />
                )
            }),
        };

        const fixedHeaderContent = () => {
            return (
                <TableRow>
                    <TableCell
                        key="#"
                        variant="head"
                        align='left'
                        sx={{
                            backgroundColor: 'background.paper',
                        }}
                    >
                        #
                    </TableCell>
                    <TableCell
                        key="name"
                        variant="head"
                        align='right'
                        sx={{
                            backgroundColor: 'background.paper',
                        }}
                        sortDirection={this.controller.orderBy == "name" ? this.controller.order : false}
                    >
                        <TableSortLabel
                            active={this.controller.orderBy == "name"}
                            direction={this.controller.orderBy == "name" ? this.controller.order : 'asc'}
                            onClick={this.controller.onCardSortChanged("name")}
                        >
                            {tran4ds('card_filter-tool_filter_name')}
                            {this.controller.orderBy === "name" ? (
                                <Box component="span" sx={visuallyHidden}>
                                    {this.controller.order == 'desc' ? 'sorted descending' : 'sorted ascending'}
                                </Box>
                            ) : null}
                        </TableSortLabel>
                    </TableCell>
                    <TableCell
                        key="skill-name"
                        variant="head"
                        align='right'
                        sx={{
                            backgroundColor: 'background.paper',
                        }}
                        sortDirection={this.controller.orderBy == "skill-name" ? this.controller.order : false}
                    >
                        <TableSortLabel
                            active={this.controller.orderBy == "skill-name"}
                            direction={this.controller.orderBy == "skill-name" ? this.controller.order : 'asc'}
                            onClick={this.controller.onCardSortChanged("skill-name")}
                        >
                            {tran4ds('card--skill-name')}
                            {this.controller.orderBy == "skill-name" ? (
                                <Box component="span" sx={visuallyHidden}>
                                    {this.controller.order == 'desc' ? 'sorted descending' : 'sorted ascending'}
                                </Box>
                            ) : null}
                        </TableSortLabel>
                    </TableCell>
                    <TableCell
                        key="mp-0"
                        variant="head"
                        align='right'
                        sx={{
                            backgroundColor: 'background.paper',
                        }}
                        sortDirection={this.controller.orderBy == "mp-0" ? this.controller.order : false}
                    >
                        <TableSortLabel
                            active={this.controller.orderBy == "mp-0"}
                            direction={this.controller.orderBy == "mp-0" ? this.controller.order : 'asc'}
                            onClick={this.controller.onCardSortChanged("mp-0")}
                        >
                            {tran4ds('card_filter-tool_sort_type-43')}
                            {this.controller.orderBy == "mp-0" ? (
                                <Box component="span" sx={visuallyHidden}>
                                    {this.controller.order == 'desc' ? 'sorted descending' : 'sorted ascending'}
                                </Box>
                            ) : null}
                        </TableSortLabel>
                    </TableCell>
                    <TableCell
                        key="mp-1"
                        variant="head"
                        align='right'
                        sx={{
                            backgroundColor: 'background.paper',
                        }}
                        sortDirection={this.controller.orderBy == "mp-1" ? this.controller.order : false}
                    >
                        <TableSortLabel
                            active={this.controller.orderBy == "mp-1"}
                            direction={this.controller.orderBy == "mp-1" ? this.controller.order : 'asc'}
                            onClick={this.controller.onCardSortChanged("mp-1")}
                        >
                            {tran4ds('card_filter-tool_sort_type-44')}
                            {this.controller.orderBy == "mp-1" ? (
                                <Box component="span" sx={visuallyHidden}>
                                    {this.controller.order == 'desc' ? 'sorted descending' : 'sorted ascending'}
                                </Box>
                            ) : null}
                        </TableSortLabel>
                    </TableCell>
                    <TableCell
                        key="mp-2"
                        variant="head"
                        align='right'
                        sx={{
                            backgroundColor: 'background.paper',
                        }}
                        sortDirection={this.controller.orderBy == "mp-2" ? this.controller.order : false}
                    >
                        <TableSortLabel
                            active={this.controller.orderBy == "mp-2"}
                            direction={this.controller.orderBy == "mp-2" ? this.controller.order : 'asc'}
                            onClick={this.controller.onCardSortChanged("mp-2")}
                        >
                            {tran4ds('card_filter-tool_sort_type-45')}
                            {this.controller.orderBy == "mp-2" ? (
                                <Box component="span" sx={visuallyHidden}>
                                    {this.controller.order == 'desc' ? 'sorted descending' : 'sorted ascending'}
                                </Box>
                            ) : null}
                        </TableSortLabel>
                    </TableCell>
                    <TableCell
                        key="mp-all"
                        variant="head"
                        align='right'
                        sx={{
                            backgroundColor: 'background.paper',
                        }}
                        sortDirection={this.controller.orderBy == "mp-all" ? this.controller.order : false}
                    >
                        <TableSortLabel
                            active={this.controller.orderBy == "mp-all"}
                            direction={this.controller.orderBy == "mp-all" ? this.controller.order : 'asc'}
                            onClick={this.controller.onCardSortChanged("mp-all")}
                        >
                            {tran4ds('card_filter-tool_sort_type-48')}
                            {this.controller.orderBy == "mp-all" ? (
                                <Box component="span" sx={visuallyHidden}>
                                    {this.controller.order == 'desc' ? 'sorted descending' : 'sorted ascending'}
                                </Box>
                            ) : null}
                        </TableSortLabel>
                    </TableCell>
                </TableRow>
            );
        }

        const rowContent = (_index: number, card: CardV2) => {
            const mp_sum: number = card.mp.reduce((accumulator, currentValue) => accumulator + currentValue, 0);
            const content = (
                <React.Fragment>
                    <TableCell
                        key="#"
                        align='left' dangerouslySetInnerHTML={{ "__html": card.ic }}
                    >
                    </TableCell>
                    <TableCell
                        key="name"
                        align='right'
                    >
                        <Tooltip title={tran4ds('card_filter-tool_filter_name')}>
                            <Typography>{this.controller.getCardName(card)}</Typography>
                        </Tooltip>
                    </TableCell>
                    <TableCell
                        key="skill-name"
                        align='right'
                        sortDirection={this.controller.orderBy === "skill-name" ? this.controller.order : false}
                    >
                        <Tooltip title={tran4ds('card--skill-name')}>
                            <Typography>{card.sn}</Typography>
                        </Tooltip>
                    </TableCell>
                    <TableCell
                        key="mp-0"
                        align='right'
                        sortDirection={this.controller.orderBy === "mp-0" ? this.controller.order : false}
                    >
                        <Tooltip title={tran4ds('card_filter-tool_sort_type-43')}>
                            <Typography>{card.mp[0]}</Typography>
                        </Tooltip>
                    </TableCell>
                    <TableCell
                        key="mp-1"
                        align='right'
                        sortDirection={this.controller.orderBy === "mp-1" ? this.controller.order : false}
                    >
                        <Tooltip title={tran4ds('card_filter-tool_sort_type-44')}>
                            <Typography>{card.mp[1]}</Typography>
                        </Tooltip>
                    </TableCell>
                    <TableCell
                        key="mp-2"
                        align='right'
                        sortDirection={this.controller.orderBy === "mp-2" ? this.controller.order : false}
                    >
                        <Tooltip title={tran4ds('card_filter-tool_sort_type-45')}>
                            <Typography>{card.mp[2]}</Typography>
                        </Tooltip>
                    </TableCell>
                    <TableCell
                        key="mp-all"
                        align='right'
                        sortDirection={this.controller.orderBy === "mp-all" ? this.controller.order : false}
                    >
                        <Tooltip title={tran4ds('card_filter-tool_sort_type-48')}>
                            <Typography>{mp_sum}</Typography>
                        </Tooltip>
                    </TableCell>
                    <EffectOnRowRender index={_index} card={card} ins={this.controller} />
                </React.Fragment>
            );


            return content;
        }
        return <Paper>
            <Box m={2}>
                {this.renderFilterTool()}
                <TableVirtuoso
                    style={{ height: 550, width: '100%' }}
                    data={cards}
                    components={VirtuosoTableComponents}
                    fixedHeaderContent={fixedHeaderContent}
                    itemContent={rowContent}
                />
            </Box>
        </Paper>;
    }

    componentDidMount() {
        this.controller.lazy.update();
    }

    componentDidUpdate() {
        this.controller.lazy.update();
    }
}