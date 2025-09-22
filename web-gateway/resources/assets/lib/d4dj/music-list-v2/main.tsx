import { Accordion,AccordionDetails,AccordionSummary,Box,Checkbox,Chip,FormControl,FormControlLabel,FormGroup,FormLabel,Grid,Icon,InputAdornment,Paper,Slider,Stack,Switch,Table,TableBody,TableCell,TableContainer,TableHead,TableRow,TableSortLabel,TextField,ThemeProvider,Tooltip,Typography } from "@mui/material";
import TimeWithTooltip from "components/common/time-with-tooltip";
import { ClearCountData,MusicData } from "interfaces/d4dj/music-list-v2-extended-json";
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { TableComponents,TableVirtuoso } from "react-virtuoso";
import { aroute } from "utils/ajax";
import { darkTheme } from "utils/common";
import { d4Time } from "utils/d4dj";
import { tran4ds } from "utils/i18n";
import Controller from "./controller";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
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
        return <ThemeProvider theme={darkTheme}>
            <Box component="section" className="D4DJ">
                <Stack spacing={2} className="D4FLOW">
                    {this.renderNewMusics()}
                    {this.renderHardestAP()}
                    {this.renderMusics()}
                </Stack>
            </Box>
        </ThemeProvider>
    }

    renderMusics() {
        const DisplayFields=this.controller.DisplayTableFields;
        const VirtuosoTableComponents: TableComponents<MusicData>={
            Scroller: React.forwardRef<HTMLDivElement>((props,ref) => (
                <TableContainer className="bg-rose-800" component={Paper} {...props} ref={ref} />
            )),
            Table: (props) => (
                <Table {...props} sx={{ borderCollapse: 'separate',tableLayout: 'fixed' }} />
            ),
            TableHead,
            TableRow: ({ item: _item,...props }) => <TableRow {...props} />,
            TableBody: React.forwardRef<HTMLTableSectionElement>((props,ref) => {
                return (
                    <TableBody {...props} ref={ref} />
                )
            }),

        };
        const fixedHeaderContent=() => {
            return (
                <TableRow>
                    <TableCell
                        key="#"
                        variant="head"
                        align='left'
                        className="D4TableHeadKey"
                        sortDirection={this.controller.OrderBy===null? this.controller.Order:false}
                    >
                        <TableSortLabel
                            active={this.controller.OrderBy===null}
                            direction={this.controller.OrderBy===null? this.controller.Order:undefined}
                            onClick={() => this.controller.onOrderByChange(null)}
                        >
                            {tran4ds('d4dj.music-list.table-viewer.field._')}
                            {this.controller.OrderBy===null? (
                                <Box component="span" sx={visuallyHidden}>
                                    {this.controller.Order==='desc'? 'sorted descending':'sorted ascending'}
                                </Box>
                            ):null}
                        </TableSortLabel>
                    </TableCell>
                    {DisplayFields.filter(v => v.is_def==true).map((field) => {
                        return <TableCell
                            variant="head"
                            align='right'
                            className={"D4TableHeadVal "+field.name}
                            sortDirection={this.controller.OrderBy===field.name? this.controller.Order:false}
                        >
                            <TableSortLabel
                                active={this.controller.OrderBy===field.name}
                                direction={this.controller.OrderBy===field.name? this.controller.Order:undefined}
                                onClick={() => this.controller.onOrderByChange(field.name)}
                            >
                                {tran4ds(`d4dj.music-list.table-viewer.field.${field.name}`)}
                                {this.controller.OrderBy===field.name? (
                                    <Box component="span" sx={visuallyHidden}>
                                        {this.controller.Order==='desc'? 'sorted descending':'sorted ascending'}
                                    </Box>
                                ):null}
                            </TableSortLabel>
                        </TableCell>
                    })}
                </TableRow>
            );
        }
        const rowContent=(_index: number,card: any) => {
            const content=(
                <React.Fragment>
                    <TableCell align='left'>
                        {this.renderMusic(card)}
                    </TableCell>
                    {DisplayFields.filter(v => v.is_def==true).map((field) => {
                        switch(field.name) {
                            case 'diffs':
                                var diffs=this.controller.FiltedCharts.filter(v => v.mid==card.id)
                                return (<TableCell align='right'>
                                    <Box className="D4Difficultys">
                                        {diffs.map((diff => {
                                            return <Tooltip title={this.controller.GetChartDiffName(diff.difficulty)}>
                                                <Chip label={diff.level} className={"D4DiffLv"+diff.difficulty} />
                                            </Tooltip>
                                        }))}
                                    </Box>
                                </TableCell>);
                            case 'note_count':
                                var diffs=this.controller.FiltedCharts.filter(v => v.mid==card.id)
                                return (<TableCell align='right'>
                                    <Box className="D4Difficultys">
                                        {diffs.map((diff => {
                                            var note_count=this.controller.GetChartNoteCounts(diff.id);
                                            return <Tooltip title={this.controller.GetChartDiffName(diff.difficulty)}>
                                                <Chip label={note_count? note_count.count:'?'} className={"D4DiffLv"+diff.difficulty} />
                                            </Tooltip>
                                        }))}
                                    </Box>
                                </TableCell>);
                            case 'category':
                                return <TableCell align='right'>
                                    <Typography>{tran4ds(`d4dj.music.category.${card.category}`)}</Typography>
                                </TableCell>;
                            default:
                                break;
                        }
                        return <TableCell align='right'>
                            <Typography>{field.name in card? card[field.name]:field.name}</Typography>
                        </TableCell>
                    })}
                </React.Fragment>
            );
            return content;
        }
        return <Box component="section">
            <Box component="div">
                <Accordion>
                    <AccordionSummary
                        expandIcon={<ExpandMoreIcon />}
                    >
                        <Typography>{tran4ds(`d4dj.music-list.table-viewer.filter._`)}</Typography>
                    </AccordionSummary>
                    <AccordionDetails>
                        <FormControl component="fieldset" variant="standard" fullWidth>
                            <FormLabel component="legend">{tran4ds(`d4dj.music-list.table-viewer.filter.diff`)}</FormLabel>
                            <FormGroup row>
                                <Stack direction="row" spacing={{ xs: 0,sm: 2 }} sx={{ width: "100%" }}>
                                    <Box component="div" sx={{
                                        width: "100%",flex: {
                                            xs: 1,
                                            sm: 3
                                        }
                                    }}>
                                        <Slider
                                            value={this.controller.DiffRangeFilter}
                                            onChange={(e,v) => this.controller.onDiffRangeFilterChange(v)}
                                            valueLabelDisplay="auto"
                                            min={this.controller.MusicDiffRanges[0]}
                                            max={this.controller.MusicDiffRanges[1]}
                                            marks={this.controller.MusicDiffRanges.map(v => {
                                                return {
                                                    value: v,
                                                    label: `${v}`,

                                                }
                                            })}
                                            step={0.5}
                                        />
                                    </Box>
                                    <Box sx={{
                                        display: { xs: 'none',sm: 'block' },flex: {
                                            sm: 1,
                                        }
                                    }}>
                                        <TextField
                                            InputProps={{
                                                startAdornment: <InputAdornment position="start">{'≧'}</InputAdornment>,
                                            }}
                                            value={this.controller.DiffRangeFilter[0]}
                                            onChange={(event: React.ChangeEvent<HTMLInputElement>) => {
                                                const ran=this.controller.DiffRangeFilter;
                                                ran[0]=parseFloat(event.target.value);
                                                this.controller.onDiffRangeFilterChange(ran);
                                            }}
                                            fullWidth
                                        />
                                    </Box>
                                    <Box sx={{
                                        display: { xs: 'none',sm: 'block' },flex: {
                                            sm: 1,
                                        }
                                    }}>
                                        <TextField
                                            InputProps={{
                                                startAdornment: <InputAdornment position="start">{'≦'}</InputAdornment>,
                                            }}
                                            value={this.controller.DiffRangeFilter[1]}
                                            onChange={(event: React.ChangeEvent<HTMLInputElement>) => {
                                                const ran=this.controller.DiffRangeFilter;
                                                ran[1]=parseFloat(event.target.value);
                                                this.controller.onDiffRangeFilterChange(ran);
                                            }}
                                            fullWidth
                                        />
                                    </Box>
                                </Stack>
                                {this.controller.ChartDifficultyNames.map(v => {
                                    return <FormControlLabel
                                        control={<Checkbox checked={this.controller.DiffTypeFilter.includes(v.difficulty)} onChange={(e,val) => this.controller.onDiffTypeFilterChange(v.difficulty,val)} />}
                                        label={v.name}
                                        labelPlacement="bottom"
                                    />
                                })}
                            </FormGroup>
                        </FormControl>
                        <FormControl component="fieldset" variant="standard" fullWidth>
                            <FormLabel component="legend">{tran4ds(`d4dj.music-list.table-viewer.filter.name`)}</FormLabel>
                            <FormGroup>
                                <Grid container spacing={{ xs: 1,md: 2 }} columns={{ xs: 1,sm: 2 }}>
                                    <Grid size={1}>
                                        <TextField label={tran4ds(`d4dj.music-detail--chart-info.title`)} variant="outlined"
                                            value={this.controller.MusicTitleFilter}
                                            onChange={(event: React.ChangeEvent<HTMLInputElement>) => {
                                                this.controller.onMusicTitleFilterChange(event.target.value);
                                            }}
                                            fullWidth
                                        />
                                    </Grid>
                                    <Grid size={1}>
                                        <TextField label={tran4ds(`d4dj.music-detail--chart-info.lyrist`)} variant="outlined"
                                            value={this.controller.MusicLyristFilter}
                                            onChange={(event: React.ChangeEvent<HTMLInputElement>) => {
                                                this.controller.onMusicLyristFilterChange(event.target.value);
                                            }}
                                            fullWidth
                                        />
                                    </Grid>
                                    <Grid size={1}>
                                        <TextField label={tran4ds(`d4dj.music-detail--chart-info.composer`)} variant="outlined"
                                            value={this.controller.MusicComposerFilter}
                                            onChange={(event: React.ChangeEvent<HTMLInputElement>) => {
                                                this.controller.onMusicComposerFilterChange(event.target.value);
                                            }}
                                            fullWidth
                                        />
                                    </Grid>
                                    <Grid size={1}>
                                        <TextField label={tran4ds(`d4dj.music-detail--chart-info.arranger`)} variant="outlined"
                                            value={this.controller.MusicArrangerFilter}
                                            onChange={(event: React.ChangeEvent<HTMLInputElement>) => {
                                                this.controller.onMusicArrangerFilterChange(event.target.value);
                                            }}
                                            fullWidth
                                        />
                                    </Grid>
                                </Grid>
                            </FormGroup>
                        </FormControl>
                    </AccordionDetails>
                </Accordion>
                <Accordion>
                    <AccordionSummary
                        expandIcon={<ExpandMoreIcon />}
                    >
                        <Typography>{tran4ds(`d4dj.music-list.table-viewer.display._`)}</Typography>
                    </AccordionSummary>
                    <AccordionDetails>
                        <FormControl component="fieldset" variant="standard" fullWidth>
                            <FormLabel component="legend">{tran4ds(`d4dj.music-list.table-viewer.display.fields`)}</FormLabel>
                            <FormGroup row>
                                {this.controller.DisplayTableFields.map((v) => {
                                    return <FormControlLabel
                                        control={
                                            <Switch checked={v.is_def} onChange={(_,new_val) => this.controller.onDisplayFieldChange(v.name,new_val)} />
                                        }
                                        label={tran4ds(`d4dj.music-list.table-viewer.field.${v.name}`)}
                                    />
                                })}
                            </FormGroup>
                        </FormControl>
                        <FormControl component="fieldset" variant="standard" fullWidth>
                            <FormLabel component="legend">{tran4ds(`d4dj.music-list.table-viewer.display.others`)}</FormLabel>
                            <FormGroup row>
                                {this.controller.DisplayOtherFields.map((v) => {
                                    return <FormControlLabel
                                        control={
                                            <Switch checked={v.is_def} onChange={(_,new_val) => this.controller.onDisplayFieldChange(v.name,new_val)} />
                                        }
                                        label={tran4ds(`d4dj.music-list.table-viewer.field.${v.name}`)}
                                    />
                                })}
                            </FormGroup>
                        </FormControl>
                    </AccordionDetails>
                </Accordion>
            </Box>
            <TableVirtuoso
                className="D4MusicList"
                data={this.controller.FiltedMusics}
                itemContent={rowContent}
                components={VirtuosoTableComponents}
                fixedHeaderContent={fixedHeaderContent}
            />
        </Box>
    }

    renderMusic(music: MusicData,clear_data?: ClearCountData) {
        let render_preview=music.preview_url!=null;
        const now=Date.now()/1000;
        const arts=this.controller.GetMusicArts(music);
        if(render_preview) {
            if(now<music.start_time||now>music.end_time) {
                render_preview=false;
            }
        }
        return <Box className={"D4Music"+(render_preview? ' js-audio--player':'')} data-audio-url={music.preview_url}>
            <Box className="js-audio--play">
                <Box className="D4MusicCover">
                    <img srcSet={this.controller.GetMusicCoverUrl(music.id)} loading="lazy" />
                </Box>
                {render_preview? <Box className="music-div-container">
                    <Box className="circular-progress">
                        <Box className="music-div__play">
                            <Box component="span" className="play-button"></Box>
                        </Box>
                        <Box className="circular-progress__slice">
                            <Box className="circular-progress__circle"></Box>
                            <Box className="circular-progress__circle circular-progress__circle--fill"></Box>
                        </Box>
                    </Box>
                </Box>:null}
            </Box>
            <a href={aroute(this.controller.settings.end_point,'music.detail',{ musicId: music.id })}>
                <Box className="D4MusicInfo">
                    <Box>
                        <Box className="D4MusicTitle">{music.name}</Box>
                        {clear_data? <Box className="D4MusicClearCount">
                            <Icon baseClassName="fas" className="fa-solid fa-star"></Icon>
                            <Typography component="span">{clear_data.count}</Typography>
                        </Box>:null}
                    </Box>
                    {arts.slice(0,arts.length>2? 2:1).map(v => {
                        return <Box className="D4MusicArt">
                            {v}
                        </Box>
                    })}
                    <Box>
                        <Box className="D4MusicComposer">
                            {arts.length>1? arts[arts.length-1]:null}
                        </Box>
                        {clear_data? null:<Box className="D4MusicRcDate">
                            <TimeWithTooltip dateTime={d4Time(music.start_time)} format="lll" />
                        </Box>}
                    </Box>
                </Box>
            </a>
        </Box>;
    }

    renderHardestAP() {
        const ez_counts=this.controller.ClearCountByEz
        const nm_counts=this.controller.ClearCountByNm
        const hr_counts=this.controller.ClearCountByHr
        const ex_counts=this.controller.ClearCountByEx
        const count_display: { [key: string]: ClearCountData[] }={
            'Expert': ex_counts,
            'Hard': hr_counts,
            'Normal': nm_counts,
            'Easy': ez_counts,
        }
        return <Box component="section">
            <h3 className="">{tran4ds('d4dj.music-list.hardest-ap.title')}</h3>
            <Box component="section" className="D4ClearCountGroup">
                {Object.keys(count_display).map(
                    (display_key) => {
                        const counts=count_display[display_key];

                        return <Box className="D4ClearCountContent">
                            <Box className="D4ClearCountTitle">
                                <Typography component="span" className={"D4"+display_key}>{display_key}</Typography>
                            </Box>
                            <Box className="D4ClearCountList">
                                {counts.length>0? counts.map((clear_data) => {
                                    const music=this.controller.GetMusicById(clear_data.chart_id);
                                    return music? this.renderMusic(music,clear_data):null;
                                }):<Box textAlign={"center"}>
                                        <Typography>{tran4ds('d4dj.music-list.hardest-ap.no-data')}</Typography>
                                </Box>}
                            </Box>
                        </Box>
                    }
                )}
            </Box>
        </Box>
    }

    renderNewMusics() {
        const musics=this.controller.NewMusics;
        return (<Box component="section">
            <h3 className="">{tran4ds('d4dj.music-list.new-music.title')}</h3>
            {musics.map((music) => {
                return this.renderMusic(music);
            })}
        </Box>);
    }

    componentWillUnmount() {
        this.controller.destroy();
    }
}