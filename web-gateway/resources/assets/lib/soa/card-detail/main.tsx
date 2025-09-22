import { ThemeProvider } from "@emotion/react";
import { Accordion,AccordionDetails,AccordionSummary,Box,CardMedia,Divider,FormControl,FormControlLabel,FormGroup,FormLabel,Grid,Pagination,Paper,Stack,Switch,Table,TableBody,TableCell,TableContainer,TableHead,TableRow,TableSortLabel,Typography } from "@mui/material";
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import Controller from "./controller";
import { renderVersionInfo } from "soa/common";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import { TableComponents,TableVirtuoso } from "react-virtuoso";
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

        this.controller=new Controller(this.props.container,this.props.newBody);

        makeObservable(this);
    }

    render() {
        return (
            <ThemeProvider theme={darkTheme}>
                <Box component="section" sx={{ p: 2 }} className="bg-rose-950 rounded">
                    <Stack spacing={2}>
                        {renderVersionInfo(this.controller.settings.version_info)}
                        {this.renderCards()}
                        {this.renderSetEffectSeries()}
                        {this.renderCardStorys()}
                    </Stack>
                </Box>
            </ThemeProvider>
        );
    }

    renderCards() {
        let Cards=this.controller.Cards;
        let CardDisplayeValues=this.controller.CardDisplayeValues;
        return Cards&&Cards.length>0? Cards.map(card => {
            let evo=this.controller.getCardEvo(card.id);
            return (<>
                <Box component="section" sx={{ p: 1 }} className="bg-rose-900 rounded">
                    <Stack spacing={1}>
                        <Typography component="h4" className="text-xl font-bold">{card.name}</Typography>
                        <Box className="flex flex-wrap">
                            <Box className="flex-1">
                                <CardMedia
                                    component="img"
                                    sx={{ width: '100%',maxWidth: "132px" }}
                                    src={card.pic}
                                    alt={card.name}
                                />
                            </Box>
                            <Box className="flex-0 md:flex-1">
                                <TableContainer component={Paper}>
                                    <Table size="small">
                                        <TableBody className="bg-rose-600/75 divide-y divide-rose-900">
                                            {CardDisplayeValues? CardDisplayeValues.map((val) => (
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        {tran4ds(`card-list--card-type--${val.key}`)}
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0">{card[val.key]}</TableCell>
                                                </TableRow>
                                            )):null}
                                        </TableBody>
                                    </Table>
                                </TableContainer>
                            </Box>
                        </Box>
                        {card['quest_skill']||card['front_skill']||card['auto_skill']? (<Stack spacing={1} direction="row" justifyContent="space-around" alignItems="stretch" useFlexGap className="flex-wrap lg:!flex-nowrap">
                            {['quest_skill','front_skill','auto_skill'].map(skill_key => {
                                if(card[skill_key]) {
                                    const skill=this.controller.getSkillById(card[skill_key])
                                    return <TableContainer component={Paper} className="basis-full lg:basis-1/3">
                                        <Table size="small" className="h-100">
                                            <TableBody className="bg-rose-600/75 divide-y divide-rose-900">
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        {tran4ds(`card-detail--${skill_key}`)}
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0 bg-rose-950/50">{skill?.name}</TableCell>
                                                </TableRow>
                                                <TableRow className="bg-rose-950/50 h-full">
                                                    <TableCell component="th" scope="row" className="border-0" colSpan={2}>{skill?.description}</TableCell>
                                                </TableRow>
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        SP
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0">{skill?.sp}</TableCell>
                                                </TableRow>
                                            </TableBody>
                                        </Table>
                                    </TableContainer>
                                }
                            })}
                        </Stack>):null}
                        {card['art']||card['quest_art']? (<Stack spacing={1} direction="row" justifyContent="space-around" alignItems="stretch" useFlexGap className="flex-wrap lg:!flex-nowrap">
                            {['art','quest_art'].map(skill_key => {
                                if(card[skill_key]) {
                                    const skill=this.controller.getArtById(card[skill_key])
                                    return <TableContainer component={Paper} className="basis-full lg:basis-1/2">
                                        <Table size="small" className="h-100">
                                            <TableBody className="bg-rose-600/75 divide-y divide-rose-900">
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        {tran4ds(`card-detail--${skill_key}`)}
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0 bg-rose-950/50">{skill?.name}</TableCell>
                                                </TableRow>
                                                <TableRow className="bg-rose-950/50 h-full">
                                                    <TableCell component="th" scope="row" className="border-0" colSpan={2}>{skill?.description}</TableCell>
                                                </TableRow>
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        SP
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0">{skill?.sp}</TableCell>
                                                </TableRow>
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        {tran4ds(`card-detail--lead-time`)}
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0">{skill?.lead_time}</TableCell>
                                                </TableRow>
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        {tran4ds(`card-detail--duration`)}
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0">{skill?.duration}</TableCell>
                                                </TableRow>
                                            </TableBody>
                                        </Table>
                                    </TableContainer>
                                }
                            })}
                        </Stack>):null}
                        {card['protector_skill']? (<Stack spacing={1} direction="row" justifyContent="space-around" alignItems="stretch" useFlexGap className="flex-wrap lg:!flex-nowrap">
                            {['protector_skill'].map(skill_key => {
                                if(card[skill_key]) {
                                    const skill=this.controller.getProtectorSkillById(card[skill_key])
                                    return <TableContainer component={Paper} className="basis-full">
                                        <Table size="small" className="h-100">
                                            <TableBody className="bg-rose-600/75 divide-y divide-rose-900">
                                                <TableRow className="hover:bg-rose-950/50">
                                                    <TableCell component="th" scope="row" className="border-0">
                                                        {tran4ds(`card-detail--${skill_key}`)}
                                                    </TableCell>
                                                    <TableCell align="right" className="border-0 bg-rose-950/50">{skill?.name}</TableCell>
                                                </TableRow>
                                                <TableRow className="bg-rose-950/50 h-full">
                                                    <TableCell component="th" scope="row" className="border-0" colSpan={2}>{skill?.description}</TableCell>
                                                </TableRow>
                                            </TableBody>
                                        </Table>
                                    </TableContainer>
                                }
                            })}
                        </Stack>):null}

                    </Stack>
                </Box>
                {evo? (
                    <Box component="section" sx={{ p: 1,mx: "auto !important" }} maxWidth="sm" className="bg-rose-900 rounded">
                        <div className="grid grid-flow-row-dense grid-cols-2 md:grid-cols-3 grid-rows-auto gap-2">
                            {[1,2,3,4,5].map(seq => {
                                const item=this.controller.getItem(evo[`item${seq}`]);
                                const item_num=evo[`item_num${seq}`];
                                return item? (
                                    <div className="grid grid-cols-3 bg-rose-950/50 rounded items-center p-2">
                                        <CardMedia
                                            component="img"
                                            sx={{ width: '100%',maxWidth: "66px",m: "auto" }}
                                            src={item?.pic}
                                            alt={item?.name}
                                        />
                                        <div className="col-span-2 grid grid-rows-1 grid-cols-1">
                                            <div>
                                                <Typography component="span" className="text-md font-bold bg-rose-600/75 rounded p-1">{item?.name}</Typography>
                                            </div>
                                            <Typography component="span" className="text-sm ps-1">{tran4ds('card-detail--evo-item--num')}: {item_num}</Typography>
                                        </div>
                                    </div>
                                ):null
                            })}
                        </div>
                        <Divider>{tran4ds('card-detail--evo-item--info')}</Divider>
                        <Typography component="div" className="text-sm text-right">{tran4ds('card-detail--evo-item--money')}: {evo['money']}</Typography>
                    </Box>
                ):null}
            </>)
        }
        ):null;
    }

    renderCardStorys() {
        let CardStorys=this.controller.CardStorys;
        return CardStorys&&CardStorys.length>0? (<Box component="section" sx={{ p: 1 }} className="bg-rose-900 rounded">
            <Stack spacing={1}>
                <Typography component="h4" className="text-xl font-bold">Story</Typography>
                <Box className="bg-rose-800 rounded" sx={{ p: 1 }}>
                    <Stack spacing={2}>
                        {CardStorys&&CardStorys.length>0? (CardStorys.map(story => <Typography component="div" className="text-base">{story.story}</Typography>
                        )):(tran4ds('card-detail--story-empty'))}
                    </Stack>
                </Box>
            </Stack>
        </Box>):null;
    }

    renderSetEffectSeries() {
        let SetEffectSeries=this.controller.SetEffectSeries;
        return SetEffectSeries&&SetEffectSeries.length>0?
            (<Box component="section" sx={{ p: 1 }} className="bg-rose-900 rounded">
                <Stack spacing={1}>
                    <Typography component="h4" className="text-xl font-bold">Set Effect Series</Typography>
                    {SetEffectSeries.map(pset => {
                        const skill=this.controller.getSkillById(pset?.['skill_id'])
                        return <TableContainer component={Paper} className="basis-full lg:basis-1/3">
                            <Table size="small" className="h-100">
                                <TableBody className="bg-rose-600/75 divide-y divide-rose-900">
                                    <TableRow className="hover:bg-rose-950/50">
                                        <TableCell component="th" scope="row" className="border-0">
                                            {tran4ds(`card-detail--set_effect`)}
                                        </TableCell>
                                        <TableCell align="right" className="border-0 bg-rose-950/50">{skill?.name}</TableCell>
                                    </TableRow>
                                    <TableRow className="bg-rose-950/50 h-full">
                                        <TableCell component="th" scope="row" className="border-0" colSpan={2}>{skill?.description}</TableCell>
                                    </TableRow>
                                    <TableRow>
                                        <TableCell component="th" scope="row" className="border-0" colSpan={2}>
                                            <Grid container spacing={1} sx={{ "mt": 0 }}>
                                                {[1,2,3,4].map(name_seq => {
                                                    let eqs=this.controller.getCardsByUid(pset?.[`card_uid${name_seq}`])
                                                    const seq=Math.max(0,this.controller.SetsPage-1);
                                                    return <Grid size={{ xs: 6, md: 3 }} className="hover:bg-rose-950/50" sx={{ "p": 2,"m": 0 }}>
                                                        <Stack spacing={1}>
                                                            {eqs? (<a href={eqs[seq]?.url}><CardMedia
                                                                component="img"
                                                                sx={{ width: '100%',maxWidth: "132px",mx: "auto !important" }}
                                                                src={eqs[seq]?.pic}
                                                                alt={eqs[seq]?.name}
                                                            /></a>):null}
                                                            <Typography component="span" className="text-sm font-bold" align="center">
                                                                {pset?.[`name${name_seq}`]}
                                                            </Typography>
                                                        </Stack>
                                                    </Grid>
                                                })}
                                            </Grid>
                                            <Pagination className="mt-2 flex justify-center" count={this.controller.SetEffectMaxCount} variant="outlined" shape="rounded" page={this.controller.SetsPage} onChange={this.controller.UpdateSetsPage} hidePrevButton hideNextButton />
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </TableContainer>
                    })}
                </Stack>
            </Box >)
            :null;
    }
}