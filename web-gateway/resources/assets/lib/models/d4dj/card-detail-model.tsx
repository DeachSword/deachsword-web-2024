
import { action, computed, makeObservable, observable, runInAction } from 'mobx';
import { observer } from 'mobx-react';
import * as React from 'react';

import { Badge, Button, Card, CardActionArea, CardContent, CardMedia, Dialog, DialogActions, DialogContent, DialogContentText, DialogTitle, Divider, FormControl, Grid, IconButton, ImageList, ImageListItem, ImageListItemBar, InputLabel, List, ListItem, ListItemIcon, ListItemText, ListSubheader, listSubheaderClasses, MenuItem, Paper, Select, SelectChangeEvent, Slider, Stack, styled, Table, TableBody, TableCell, tableCellClasses, TableContainer, TableHead, TableRow, ThemeProvider, ToggleButton, ToggleButtonGroup, Tooltip, Typography } from '@mui/material';
import CardModel from './card-model';
import { data, each } from 'jquery';
import { parseJson } from 'utils/json';

import FavoriteIcon from '@mui/icons-material/Favorite';
import QueryBuilderIcon from '@mui/icons-material/QueryBuilder';
import SwitchAccessShortcutAddIcon from '@mui/icons-material/SwitchAccessShortcutAdd';
import AutoAwesomeIcon from '@mui/icons-material/AutoAwesome';
import DownloadForOfflineIcon from '@mui/icons-material/DownloadForOffline';
import { CardFavResp } from 'interfaces/d4dj/api-resp';
import { onXhrError } from 'utils/ajax';
import { CardDetailExtendedJson, Ways2GetBase, Ways2GetComm, Ways2GetDebug, Ways2GetType } from 'interfaces/d4dj/card-detail-extended-json';
import FavoriteBtn from 'components/d4dj/favorite-btn';
import { setI18n, tran4ds } from 'utils/i18n';
import StoryModel, { StoryCategory } from './story-model';
import { Story } from 'interfaces/d4dj/story-data';
import { darkTheme } from 'utils/common';
import StoryStepDisplayDiv from 'components/d4dj/story-step-display-div';
import { eachNewBody } from 'models/common';
import { currentUrl } from 'utils/turbolinks';

const PrettoSlider = styled(Slider)({
    color: '#52af77',
    height: 8,
    '& .MuiSlider-track': {
        border: 'none',
    },
    '& .MuiSlider-thumb': {
        height: 24,
        width: 24,
        backgroundColor: '#fff',
        border: '2px solid currentColor',
        '&:focus, &:hover, &.Mui-active, &.Mui-focusVisible': {
            boxShadow: 'inherit',
        },
        '&:before': {
            display: 'none',
        },
    },
    '& .MuiSlider-valueLabel': {
        lineHeight: 1.2,
        fontSize: 12,
        background: 'unset',
        padding: 0,
        width: 32,
        height: 32,
        borderRadius: '50% 50% 50% 0',
        backgroundColor: '#52af77',
        transformOrigin: 'bottom left',
        transform: 'translate(50%, -100%) rotate(-45deg) scale(0)',
        '&:before': { display: 'none' },
        '&.MuiSlider-valueLabelOpen': {
            transform: 'translate(50%, -100%) rotate(-45deg) scale(1)',
        },
        '& > *': {
            transform: 'rotate(45deg)',
        },
    },
    '& .MuiSlider-markLabel': {
        color: 'rgb(255, 255, 255)',
        '&.MuiSlider-markLabelActive': {
            color: 'rgb(215 98 98)',
        },
    }
});

const ListSubheaderV2 = styled(ListSubheader)(({ theme }) => ({
    [`&.${listSubheaderClasses.root}`]: {
        backgroundColor: '#42a5f5',
        color: '#fff',
        borderRadius: '4px 4px 0 0'
    }
}));

const StyledTableCell = styled(TableCell)(({ theme }) => ({
    [`&.${tableCellClasses.head}`]: {
        backgroundColor: '#42a5f5',
        color: '#fff',
    },
    [`&.${tableCellClasses.body}`]: {
        fontSize: 14,
    },
}));

const StyledTableRow = styled(TableRow)(({ theme }) => ({
    '&:nth-of-type(odd)': {
        backgroundColor: theme.palette.action.hover,
        color: '#90caf9',
    },
    // hide last border
    '&:last-child td, &:last-child th': {
        border: 0,
    },
}));

const MainItem = styled(Paper)(({ theme }) => ({
    backgroundColor: '#1A2027',
    ...theme.typography.body2,
    padding: theme.spacing(1),
    color: '#fff',
}));

interface LvRangeMarksProp {
    value: number;
    label: string;
}

interface SkillDetailProp {
    value: number;
    overrideText: string | null;
    icon: JSX.Element | null;
}

interface CardDetailSettings {
    id: number;
    card_lv: number;
    ext_lv: number;
    skill_lv: number;
    max_lv: number;
    max_rarity: number;
    max_params: number[];
    skill_name: string;
    skill_params: { [key: string]: any };

    is_fav: boolean;
    fav_count: number;
    can_fav: boolean;
    img_helpers_is_open: boolean;
    card_story_is_open: boolean;
    story: Story | null;
}

export const charToKey: Record<string, string> = {
    l: 'card_lv',
    skl: 'skill_lv',
    ext: 'ext_lv',
};
export const keyNames = ['card_lv', 'skill_lv', 'ext_lv'] as const;

export default class CardDetailModel {
    @observable state: CardDetailSettings;
    @observable cards: CardModel[];
    settings: CardDetailExtendedJson;
    @observable private favCardXhr: JQuery.jqXHR<ApiResp<CardFavResp>> | null = null;


    constructor() {
        let state: CardDetailSettings | null = null;
        const cardDetail = parseJson<CardDetailExtendedJson>('json-card-detail');
        state = {
            id: cardDetail.card_data.id,
            card_lv: 1,
            ext_lv: 0,
            skill_lv: 1,
            max_lv: 20,
            max_rarity: 1,
            max_params: cardDetail.card_data.max_params,
            skill_name: cardDetail.card_data.skill_name,
            skill_params: cardDetail.card_data.skill_params,
            is_fav: cardDetail.card_data.is_fav,
            fav_count: cardDetail.card_data.fav_count,
            can_fav: cardDetail.card_data.can_fav,
            img_helpers_is_open: false,
            card_story_is_open: false,
            story: null
        };
        if (cardDetail.story_data && cardDetail.story_data.length > 0) {
            let storyModel = new StoryModel(cardDetail.story_data, StoryCategory.Card, cardDetail.card_data.id);
            state.story = storyModel.Story;

        }

        this.state = state;
        this.cards = [];
        this.settings = cardDetail;
        setI18n(cardDetail.i18n);
        makeObservable(this);
    }

    CurrentCardLv = observer(() => {
        return <>
            {this.state.card_lv}
        </>
    })

    CurrentCardExtLv = observer(() => {
        const extLvImg = {
            0: 'Zero',
            1: 'One',
            2: 'Two',
            3: 'Three',
            4: 'Four'
        }
        return <ToggleButtonGroup
            value={this.state.ext_lv}
            exclusive
            onChange={this.onExtLvChanged}
            size="small"
        >
            {
                Object.entries(extLvImg).map((k) => (
                    <ToggleButton value={Number(k[0])}>
                        <div>
                            <img
                                src="/db/d4dj/images/ab/_/ExTraining_Icon.png"
                                srcSet="/db/d4dj/images/ab/_/ExTraining_Icon.png"
                                loading="lazy"
                                className="img-fluid"
                            />
                            <div className="card-img-overlay"
                                style={{
                                    "padding": '0',
                                }}>
                                <img
                                    src={`/db/d4dj/images/ab/_/ExTraining_Icon_${k[1]}.png`}
                                    srcSet={`/db/d4dj/images/ab/_/ExTraining_Icon_${k[1]}.png`}
                                    loading="lazy"
                                    className="img-fluid w-100 h-100"
                                    style={{
                                        "padding": '25% 35% 35%'
                                    }}
                                />
                            </div>
                        </div>
                    </ToggleButton>
                ))
            }
        </ToggleButtonGroup>
    })

    CurrentCardLvRange = observer(() => {
        return <>
            <PrettoSlider
                defaultValue={this.state.card_lv}
                value={this.state.card_lv}
                aria-label="Default"
                valueLabelDisplay="auto"
                marks={this.getLvRangeMarks}
                onChange={this.handleLvRangeChange}
                min={1}
                max={this.CardMaxLvlIfEvolution} />
        </>
    })

    CurrentCardMaxParameters = observer(() => {
        let rowKeys: string[] = [
            tran4ds('card-detail_ability-h'),
            tran4ds('card-detail_ability-t'),
            tran4ds('card-detail_ability-p'),
            tran4ds('card-detail_ability-a')
        ]
        let rows: number[] = [0, 0, 0, 0];
        let aSr: number[] = [0.5, 0.1, 0.2, 0.25, 0.45];
        let bSr: number[] = [0.5, 0.1, 0.2, 0.3];
        let aElv: number[] = [0, 200, 600, 1200, 2800];
        let bElv: number[] = [0, 200, 600, 1800];
        let aExt: number[] = [0, 2000, 2500, 3000, 4500];
        let exRows: any[] = ['', '', '', ''];
        let isExt = this.state.ext_lv > 0 && this.state.ext_lv < 5;
        let _maxValue = Math.max(...this.state.max_params);
        let _maxIndex = -1;

        this.state.max_params.map((v, i) => {
            let eLv = this.CardEvolutionLv,
                nELv = eLv + 1 <= this.CardMaxRarity && this.CardMaxRarity >= 3 ? eLv + 1 : 0,
                fELv = this.CardMaxRarity == 4 ? aElv[eLv] : bElv[eLv],
                fSr = this.CardMaxRarity == 4 ? aSr[eLv] : bSr[eLv],
                nSr = this.CardMaxRarity == 4 ? aSr[nELv] : bSr[nELv],
                min = v * (0.5 + (fSr == 0.5 ? 0 : fSr)) + fELv,
                max = v * (0.5 + nSr) + fELv,
                dLv = eLv == 0 ? this.state.card_lv - 1 : Math.abs(this.state.card_lv - (this.CardMaxRarity + eLv - 1) * 10),
                diff = (max - min) / ((eLv == 0 ? this.CardMaxRarity * 10 : 11) - 1),
                v2 = Math.floor(min + dLv * diff);
            rows[i] = v2;
            let needFixExtVal = false;
            if (v === _maxValue && isExt) {
                rows[i] += aExt[this.state.ext_lv]
                _maxIndex = i;
                needFixExtVal = true;
            }
            rows[3] += rows[i];

            if (nELv != 0 && this.state.card_lv == this.CardMaxLvl + eLv * 10) {
                let fELv2 = this.CardMaxRarity == 4 ? aElv[nELv] : bElv[nELv],
                    max_e = v * (0.5 + nSr) + fELv2;
                if (needFixExtVal) {
                    max_e += aExt[this.state.ext_lv]
                }
                exRows[i] = Math.floor(max_e);
                if (exRows[3] == '') {
                    exRows[3] = 0;
                }
                exRows[3] += exRows[i];
            }
        })
        return <>
            <TableContainer component={Paper} className="h-100">
                <Table>
                    <TableHead>
                        <TableRow>
                            <StyledTableCell>{tran4ds('card-detail_ability')}</StyledTableCell>
                            <StyledTableCell align="right">{tran4ds('card-detail_ability-val')}</StyledTableCell>
                        </TableRow>
                    </TableHead>
                    <TableBody>
                        {rows.map((row, i) => (
                            <StyledTableRow
                                key={rowKeys[i]}
                            >
                                <StyledTableCell component="th" scope="row">
                                    {rowKeys[i]}
                                </StyledTableCell>
                                <StyledTableCell align="right">
                                    <span
                                        style={{
                                            color: isExt && (_maxIndex == i || i == 3) ? '#ce93d8' : 'black'
                                        }}
                                    >
                                        {row}
                                    </span>
                                    {
                                        exRows[i] != '' ?
                                            (<Tooltip title={tran4ds('card-detail_ability-if-limit_break')} arrow>
                                                <span
                                                    style={{ color: 'red' }}
                                                    className="ms-2"
                                                >
                                                    ({exRows[i]})
                                                </span>
                                            </Tooltip>) : null
                                    }
                                </StyledTableCell>
                            </StyledTableRow >
                        ))}
                    </TableBody>
                </Table>
            </TableContainer>
        </>
    })

    CurrentCardSkillDiv = observer(() => {
        let SkillDetail = this.CardSkills;
        return <List
            sx={{ width: '100%', height: '100%' }}
            // component="nav"
            component={Paper}
            subheader={
                <ListSubheaderV2>
                    <Grid
                        container
                        direction="row"
                        justifyContent="space-between"
                        alignItems="center"
                    >
                        <Grid>
                            {this.state.skill_name}
                        </Grid>
                        <Grid>
                            <FormControl sx={{ m: 1, minWidth: 120 }}>
                                <InputLabel id="sklv-label">SLv</InputLabel>
                                <Select
                                    labelId="sklv-label"
                                    value={this.state.skill_lv}
                                    label="SLv"
                                    onChange={this.onSkillLvChanged}
                                >
                                    {[...Array(5)].map((_, i) =>
                                        <MenuItem value={i + 1}>{i + 1}</MenuItem>
                                    )}
                                </Select>
                            </FormControl>
                        </Grid>
                    </Grid>

                </ListSubheaderV2>
            }
        >
            {Object.entries(SkillDetail).map((k, i, arr) => (
                <>
                    <ListItem>
                        {
                            k[1].icon != null ? (<ListItemIcon>
                                {k[1].icon}
                            </ListItemIcon>) : null
                        }
                        <ListItemText primary={k[0]} secondary={k[1].overrideText} />
                    </ListItem>
                    {(i + 1) < arr.length ? <Divider /> : null}
                </>

            ))}
        </List>
    })

    CurrentMoreInfoDiv = observer(() => {
        let imgs: CardModel[] = [];
        let imgs_src: string[] = [];
        let base64_imgs: string[] = [];
        function downloadBase64File(n: string, dataURL: string) {
            dataURL = dataURL.replace(/^data:image\/(png|jpg);base64,/, "");
            const linkSource = `data:application/octet-stream;base64,${dataURL}`;
            const downloadLink = document.createElement("a");
            downloadLink.href = linkSource;
            downloadLink.download = `${n}.jpg`;
            downloadLink.click();
        }
        function getBase64Image(img: any) {
            var canvas = document.createElement("canvas");
            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;
            var ctx = canvas.getContext("2d");
            ctx!.drawImage(img, 0, 0);
            var dataURL = canvas.toDataURL("image/png");
            return dataURL;
        }
        this.cards.forEach((card) => {
            card.illustImgs.forEach((illust) => {
                if (illust.attr('data-ll-status') == "loaded" || illust.get(0)?.complete) {
                    // check complete for caches...
                    base64_imgs.push(getBase64Image(illust.get(0)))
                    imgs_src.push(illust.attr('src') ?? "")
                    imgs.push(card);
                }
            })
        })
        return <>
            <Button variant="outlined" onClick={() => { this.state.img_helpers_is_open = true; }}>
                {tran4ds('card-detail_btn-img-helper')}
            </Button>
            <Dialog
                fullWidth
                maxWidth="md"
                open={this.state.img_helpers_is_open}
                onClose={() => { this.state.img_helpers_is_open = false; }}
            >
                <DialogTitle>{tran4ds('card-detail_btn-img-helper_title')}</DialogTitle>
                <DialogContent>
                    <DialogContentText>
                        {tran4ds('card-detail_btn-img-helper_desc')}
                    </DialogContentText>
                    <ImageList sx={{ width: "100%", height: "50vh" }}>
                        {base64_imgs.map((img, i) => (
                            <ImageListItem>
                                <img src={img} />
                                <ImageListItemBar
                                    title={imgs[i].cardName}
                                    subtitle={imgs[i].cardId}
                                    actionIcon={
                                        <IconButton
                                            sx={{ color: 'rgba(255, 255, 255, 0.54)' }}
                                            onClick={() => downloadBase64File(`${imgs[i].cardUnitId}_${imgs[i].checkIllustTypeByUrl(imgs_src[i])}`, img)}
                                        >
                                            <DownloadForOfflineIcon />
                                        </IconButton>
                                    }
                                />
                            </ImageListItem>
                        ))}
                    </ImageList>
                </DialogContent>
                <DialogActions>
                    <Button onClick={() => { this.state.img_helpers_is_open = false; }}>Close</Button>
                </DialogActions>
            </Dialog>
        </>
    })


    CurrentCardStoryDiv = observer(() => {
        let story = this.CardStory!;
        return <>
            <Button variant="outlined" onClick={() => { this.state.card_story_is_open = true; }}>
                {tran4ds('card-detail_btn-card_story')}
            </Button>
            <Dialog
                fullWidth
                maxWidth="md"
                open={this.state.card_story_is_open}
                onClose={() => { this.state.card_story_is_open = false; }}
            >
                <DialogTitle>{story.title}</DialogTitle>
                <DialogContent>
                    <DialogContentText>
                        {story.scene}
                    </DialogContentText>
                    <StoryStepDisplayDiv story={story} haveFav={this.state.is_fav} forbiddenMsg={tran4ds('card-detail_story-precondition')} />
                </DialogContent>
                <DialogActions>
                    <Button onClick={() => { this.state.card_story_is_open = false; }}>Close</Button>
                </DialogActions>
            </Dialog>
        </>
    })

    renderMainDiv = () => {
        const allWays2get = this.GetAllWays2get();
        return (
            <ThemeProvider theme={darkTheme}>
                <Stack spacing={2}>
                    <Stack
                        direction="column"
                        justifyContent="flex-start"
                        alignItems="stretch"
                        spacing={1}
                    >
                        <MainItem>
                            <Grid container spacing={2}>
                                <Grid>
                                    <FavoriteBtn favCount={this.state.fav_count} canFav={this.state.can_fav} isFav={this.state.is_fav} onClick={this.favCurrCard} />
                                </Grid>
                                <Grid>
                                    <this.CurrentMoreInfoDiv />
                                </Grid>
                                {this.CardStory != null ? (<Grid>
                                    <this.CurrentCardStoryDiv />
                                </Grid>) : null}
                            </Grid>
                        </MainItem>
                    </Stack>
                    <Stack
                        direction="column"
                        justifyContent="flex-start"
                        alignItems="stretch"
                        spacing={1}
                    >
                        <Typography variant="h4" component="h3" gutterBottom>
                            <Badge badgeContent={allWays2get.length} color="primary">獲取途徑</Badge>
                        </Typography>
                        <Grid container spacing={2.5} sx={{ width: '100%' }} alignItems="stretch">
                            {allWays2get.map((data) => {
                                switch (data.type) {
                                    case Ways2GetType.Debug:
                                        console.log(data);
                                        return;
                                    case Ways2GetType.EventPointReward:
                                    case Ways2GetType.LoginBonusReward:
                                    case Ways2GetType.CommGacha:
                                    case Ways2GetType.Gacha:
                                    case Ways2GetType.ExchangeShop:
                                        const commWay = data as Ways2GetComm;
                                        return <Grid size={{ xs: 12,sm: 6,lg: 4 }}>
                                            <Card sx={{ width: '100%', height: '100%' }}>
                                                <CardActionArea href={commWay.url} sx={{ width: '100%', height: '100%' }} disabled={commWay.url == null}>
                                                    {commWay.img ? <CardMedia
                                                        component="img"
                                                        image={commWay.img}
                                                        sx={{ p: 2 }}
                                                    /> : null}
                                                    <CardContent>
                                                        <Typography gutterBottom variant="h5" component="div" noWrap title={commWay.name}>
                                                            {commWay.name}
                                                        </Typography>
                                                        {commWay.text ? <Typography gutterBottom variant="body2" color="text.secondary">
                                                            {commWay.text}
                                                        </Typography> : null}
                                                    </CardContent>
                                                </CardActionArea>
                                            </Card>
                                        </Grid>
                                    default:
                                        return;
                                }
                            })}
                        </Grid>
                    </Stack>
                </Stack>
            </ThemeProvider>
        )
    }

    renderLv = () => (
        <this.CurrentCardLv />
    );

    renderExtLv = () => (
        <this.CurrentCardExtLv />
    )

    renderLvRange() {
        return (
            <this.CurrentCardLvRange />
        );
    }

    renderMaxParameters() {
        return (
            <this.CurrentCardMaxParameters />
        );
    }

    renderSkillDiv() {
        return (
            <this.CurrentCardSkillDiv />
        );
    }

    GetAllWays2get = (debug = false) => {
        let res: Ways2GetBase[] = [];
        this.settings.ways2get.forEach(element => {
            if (!debug && element.type == Ways2GetType.Debug) {
                return;
            }
            res.push(element);
        });
        return res;
    }

    @action
    private readonly handleLvRangeChange = (event: Event, newValue: number | number[]) => {
        if (!(newValue instanceof Array)) {
            if (this.state.card_lv !== newValue) {
                this.state.card_lv = newValue;
                this.syncCardData()
            }
        }
    }

    @computed
    get getLvRangeMarks() {
        var marks: LvRangeMarksProp[] = [];
        if (this.CardMaxRarity >= 3) {
            let min = this.CardMaxLvl
            let max = this.CardMaxLvlIfEvolution
            for (let i = 0; i <= (max - min) / 10; i++) {
                let _lv = min + (i * 10)
                let _label = `Lv.${_lv}`
                if (_lv == max) {
                    _label = `Lv.MAX`
                } else {
                    _label = tran4ds('card-detail_limit_break_label', {
                        lv: i + 1
                    })
                }
                marks.push({
                    value: _lv,
                    label: _label
                })
            }
        }
        return marks
    }

    @computed
    get CardEvolutionLv() {
        let elv = 0;
        if (this.cards) {
            this.cards.forEach(c => {
                elv = c.getCardEvolutionLv
                return true;
            })
        }
        return elv;
    }

    @computed
    get CardStory() {
        return this.state.story;
    }

    @computed
    get CardSkills() {
        const slv = this.state.skill_lv;
        let skills: { [key: string]: SkillDetailProp } = {};
        let _key = '_';
        each(this.state.skill_params, (key, value) => {
            if (value === 0) return;
            let _detail: SkillDetailProp = {
                value: 0,
                overrideText: null,
                icon: null
            };
            switch (key) {
                case "MaxRecoveryValue":
                    _key = tran4ds('card-detail_skill-recovery');
                    let _minrecv = this.state.skill_params['MinRecoveryValue'];
                    if (value != _minrecv) {
                        _detail.value = Math.floor(((
                            value - _minrecv) / 5) * slv + _minrecv);
                    } else {
                        _detail.value = value;
                    }
                    _detail.overrideText = tran4ds('card-detail_skill-recovery_desc', {
                        value: _detail.value
                    });
                    _detail.icon = <FavoriteIcon />;
                    skills[_key] = _detail;
                    break;
                case "MaxSeconds":
                    _key = tran4ds('card-detail_skill-seconds');
                    let _mins = this.state.skill_params['MinSeconds'];
                    if (value != _mins) {
                        _detail.value = Math.floor(
                            ((value - _mins) / 5) * slv + _mins);
                    } else {
                        _detail.value = value;
                    }
                    _detail.overrideText = tran4ds('card-detail_skill-seconds_desc', {
                        value: _detail.value
                    });
                    _detail.icon = <QueryBuilderIcon />;
                    skills[_key] = _detail;
                    break;
                case "ScoreUpRate":
                    _key = tran4ds('card-detail_skill-score-1');
                    _detail.value = value;
                    _detail.icon = <SwitchAccessShortcutAddIcon />;
                    _detail.overrideText = tran4ds('card-detail_skill-score-1_desc', {
                        value: _detail.value
                    });
                    skills[_key] = _detail;
                    break;
                case "PerfectScoreUpRate":
                    _key = tran4ds('card-detail_skill-score-2');
                    _detail.value = value;
                    _detail.icon = <SwitchAccessShortcutAddIcon />;
                    _detail.overrideText = tran4ds('card-detail_skill-score-2_desc', {
                        value: _detail.value
                    });
                    skills[_key] = _detail;
                    break;
                case "ComboSupportCount":
                    _key = tran4ds('card-detail_skill-combo');
                    _detail.value = value;
                    _detail.icon = <AutoAwesomeIcon />;
                    _detail.overrideText = tran4ds('card-detail_skill-combo_desc', {
                        value: _detail.value
                    });
                    skills[_key] = _detail;
                    break;
                case "GroupBonusCharacterIds":
                    if (value.length == 0) break;
                    _key = tran4ds('card-detail_group-bonus');
                    let GroupBonusRates = this.state.skill_params['GroupBonusRates'];
                    _detail.icon = <SwitchAccessShortcutAddIcon />;
                    _detail.overrideText = '';
                    for (let index = 0; index < value.length; index++) {
                        if (_detail.overrideText != '') {
                            _detail.overrideText += ', ';
                        }
                        _detail.overrideText += tran4ds('card-detail_group-bonus_desc', {
                            value: value[index],
                            value2: GroupBonusRates[index],
                        });
                    }
                    skills[_key] = _detail;
                    break;
            }
        })
        return skills;
    }

    @computed
    get CardMaxLvlIfEvolution() {
        let m = this.state.max_lv;
        if (this.CardMaxRarity >= 3) {
            return m * 2;
        }
        return m;
    }

    @computed
    get CardMaxLvl() {
        return this.state.max_lv;
    }

    @computed
    get CardMaxRarity() {
        return this.state.max_rarity;
    }

    @action
    setMaxLv(value: number) {
        this.state.max_lv = value;
    }

    @action
    setMaxRarity(value: number) {
        this.state.max_rarity = value;
    }

    @action
    clearAllCards() {
        this.cards = [];
    }

    @action
    addCardHtmlContainer(container: HTMLElement) {
        let card = new CardModel(container, true);
        if (card.getCardMaxLv > this.CardMaxLvl) {
            this.setMaxLv(card.getCardMaxLv);
        }
        if (card.getCardRarity > this.CardMaxRarity) {
            this.setMaxRarity(card.getCardRarity);
        }
        this.cards.push(card);
        this.syncCardData(); // sync for new cards
    }

    @action
    syncCardData() {
        each(this.cards, (i: number, card: CardModel) => {
            card.setCardLvl(this.state.card_lv);
            card.setCardSkillLvl(this.state.skill_lv);
            card.setCardExtLvl(this.state.ext_lv);
        })
        this.saveState2Url();
    }

    @action
    private readonly onSkillLvChanged = (event: SelectChangeEvent<number>, child: React.ReactNode) => {
        let newLv = Number(event.target.value);
        if (newLv > 0 && newLv <= 5) {
            this.state.skill_lv = newLv;
            this.syncCardData();
        }
    }

    @action
    private readonly onExtLvChanged = (event: React.MouseEvent<HTMLElement, MouseEvent>, value: string) => {
        const ext_lvs = [0, 1, 2, 3, 4];
        let _v = Number(value);
        if (ext_lvs.includes(_v)) {
            this.state.ext_lv = _v;
            this.syncCardData();
        }
    }

    @action
    private favCurrCard = (favBtn: FavoriteBtn) => {
        if (this.favCardXhr != null) return;

        this.favCardXhr = $.ajax(this.settings.end_point['api.cards.fav'], {
            data: {
                action: this.state.is_fav ? 'unfavourite' : 'favourite'
            },
            method: 'POST',
        });

        this.favCardXhr.done((res) => runInAction(() => {
            this.state.is_fav = !this.state.is_fav
            this.state.fav_count = res.result.favouriteCount
            favBtn.setState({
                is_fav: this.state.is_fav,
                fav_count: this.state.fav_count,
            })
        })).fail(
            (xhr, status) => onXhrError(xhr, status)
        ).always(action(() => {
            this.favCardXhr = null;
        }));
    }

    readonly fetchAllCardDiv = () => {
        eachNewBody('.card--div', (_, el) => {
            this.addCardHtmlContainer(el)
        })
    }

    readonly fetchAllCardDivByContainer = (container: HTMLElement) => {
        $(container).find('.card--div').each((_, el) => {
            this.addCardHtmlContainer(el)
        })
    }

    @action
    restoreStateFromUrl() {
        const url = currentUrl().href;

        const params = new URL(url).searchParams;;

        for (const [char, key] of Object.entries(charToKey)) {
            const value = params.get(char);

            if (value == null || value.length === 0) continue;
            const k2 = key as "card_lv" | "skill_lv" | 'ext_lv';
            this.state[k2] = Number(value);
        }
        this.syncCardData();
    }

    @action
    saveState2Url() {
        var q = new URLSearchParams(window.location.search);
        for (const [char, key] of Object.entries(charToKey)) {
            const k2 = key as "card_lv" | "skill_lv" | 'ext_lv';
            const v2 = this.state[k2];
            const def_v = {
                card_lv: 1,
                skill_lv: 1,
                ext_lv: 0,
            }
            if (v2 > def_v[k2]) {
                q.set(char, v2.toString());
            } else if (q.has(char)) {
                q.delete(char);
            }
        }
        if ([...q.keys()].length > 0) {
            history.replaceState(null, "", `?${q.toString()}`);
        }
    }
}