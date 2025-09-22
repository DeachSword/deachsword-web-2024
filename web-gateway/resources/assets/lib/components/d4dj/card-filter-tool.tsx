import { AccordionDetails, Avatar, Backdrop, CircularProgress, FormControl, FormControlLabel, formControlLabelClasses, FormGroup, FormLabel, Radio, RadioGroup, styled, TextField, ThemeProvider, Typography } from "@mui/material";
import { each } from "jquery";
import { action, computed, observable } from "mobx";
import CardListDivModel, { CardAbilitysDisplay, CardAbilityType } from "models/d4dj/card-list-div-model";
import { AttrType, DjUnitType, RarityType } from "models/d4dj/card-model";
import * as React from "react";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import MuiAccordion, { AccordionProps } from '@mui/material/Accordion';
import MuiSwitch, { switchClasses, SwitchProps } from '@mui/material/Switch';
import MuiAccordionSummary, {
    accordionSummaryClasses,
    AccordionSummaryProps,
} from '@mui/material/AccordionSummary';
import { tran4ds } from "utils/i18n";
import { darkTheme } from "utils/common";
import { Box } from "@mui/system";

const Avatar4CardAttrIcon = styled(Avatar)(({ }) => ({
    borderRadius: 0,
    height: 'auto',
    width: 'auto',
}));

const FormControlLabel4Icon = styled(FormControlLabel)(({ }) => ({
    [`& .${formControlLabelClasses.label}`]: {
        width: 36,
    }
}));

const Switch = styled((props: SwitchProps) => (
    <MuiSwitch {...props} />
))(() => ({
    [`& .${switchClasses.track}`]: {
        backgroundColor: '#8796A5',
    },
}));

const Accordion = styled((props: AccordionProps) => (
    <MuiAccordion elevation={0} {...props} />
))(({ theme }) => ({
    border: '1px solid rgba(255, 255, 255, 0.12)',
    backgroundColor: 'rgb(18, 18, 18)',
    color: 'rgb(255, 255, 255)',
}));

const AccordionSummary = styled((props: AccordionSummaryProps) => (
    <MuiAccordionSummary
        {...props}
    />
))(({ theme }) => ({
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    [`& .${accordionSummaryClasses.expandIconWrapper}`]: {
        color: 'rgb(255, 255, 255)'
    }
}));

interface Props {
    cardDivs: CardListDivModel[]
}

interface DisplaySettings {
    card_ability: CardAbilitysDisplay
}

enum SortType {
    None = 0,
    Rarity = 5,
    Chara = 7,
    Name = 10,
    Attr = 11,
    DjUnit = 14,
    Ability_H = 43,
    Ability_T = 44,
    Ability_P = 45,
    Ability_A = 48,
    FavoriteCount = 101
}

interface FilterSettings {
    rarity: RarityType[]
    attr: AttrType[]
    dj_unit: DjUnitType[]
    chara: number[]
    name: string | null
}

interface State {
    cardDivs: CardListDivModel[]
    display_settings: DisplaySettings
    filter: FilterSettings
    sortBy: SortType
    sortUp: boolean
    result_count: number
    isLoading: boolean
}


export default class CardFilterTool extends React.Component<Props> {
    @observable state: State;

    constructor(props: Props) {
        super(props);

        this.state = {
            cardDivs: props.cardDivs,
            display_settings: {
                card_ability: {
                    heart: false,
                    physical: false,
                    technical: false,
                    total: false,
                }
            },
            filter: {
                rarity: [],
                attr: [],
                dj_unit: [],
                chara: [],
                name: null
            },
            sortBy: SortType.None,
            sortUp: true,
            result_count: props.cardDivs.length,
            isLoading: false
        }
    }

    render() {
        return (
            <ThemeProvider theme={darkTheme}>
                <Accordion TransitionProps={{ unmountOnExit: true }}>
                    <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                        <Typography>{tran4ds('card_filter-tool_settings-display')}</Typography>
                    </AccordionSummary>
                    <AccordionDetails>
                        <FormGroup row>
                            <FormControlLabel
                                control={
                                    <Switch
                                        checked={this.state.display_settings.card_ability.heart} onChange={(_, _display) => this.onCardAbilityDisplaySettingsChanged(CardAbilityType.Heart, _display)} />
                                }
                                label={tran4ds('card_filter-tool_sort_type-43')} />
                            <FormControlLabel
                                control={
                                    <Switch
                                        checked={this.state.display_settings.card_ability.technical} onChange={(_, _display) => this.onCardAbilityDisplaySettingsChanged(CardAbilityType.Technical, _display)} />
                                }
                                label={tran4ds('card_filter-tool_sort_type-44')} />
                            <FormControlLabel
                                control={
                                    <Switch
                                        checked={this.state.display_settings.card_ability.physical} onChange={(_, _display) => this.onCardAbilityDisplaySettingsChanged(CardAbilityType.Physical, _display)} />
                                }
                                label={tran4ds('card_filter-tool_sort_type-45')} />
                            <FormControlLabel
                                control={
                                    <Switch
                                        checked={this.state.display_settings.card_ability.total} onChange={(_, _display) => this.onCardAbilityDisplaySettingsChanged(CardAbilityType.Total, _display)} />
                                }
                                label={tran4ds('card_filter-tool_sort_type-48')} />
                        </FormGroup>
                    </AccordionDetails>
                </Accordion>
                <Accordion TransitionProps={{ unmountOnExit: true }}>
                    <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                        <Typography>{tran4ds('card_filter-tool_settings-filter')}</Typography>
                    </AccordionSummary>
                    <AccordionDetails>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>{tran4ds('card_filter-tool_filter_rarity')}</FormLabel>
                            <FormGroup row>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.isRarityFilter(RarityType.N)} onChange={(_, _display) => this.onRarityFilterChanged(RarityType.N, _display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_rarity-1')} />
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.isRarityFilter(RarityType.R)} onChange={(_, _display) => this.onRarityFilterChanged(RarityType.R, _display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_rarity-2')} />
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.isRarityFilter(RarityType.SR)} onChange={(_, _display) => this.onRarityFilterChanged(RarityType.SR, _display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_rarity-3')} />
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.isRarityFilter(RarityType.SSR)} onChange={(_, _display) => this.onRarityFilterChanged(RarityType.SSR, _display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_rarity-4')} />
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.isRarityFilter(RarityType.CP)} onChange={(_, _display) => this.onRarityFilterChanged(RarityType.CP, _display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_rarity-cp')} />
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.isRarityFilter(RarityType.NV)} onChange={(_, _display) => this.onRarityFilterChanged(RarityType.NV, _display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_rarity-nv')} />
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.isRarityFilter(RarityType.SP)} onChange={(_, _display) => this.onRarityFilterChanged(RarityType.SP, _display)} />
                                    }
                                    label={tran4ds('card_filter-tool_filter_rarity-sp')} />
                            </FormGroup>
                        </FormControl>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>{tran4ds('card_filter-tool_filter_type')}</FormLabel>
                            <FormGroup row>
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isAttrFilter(AttrType.Street)} onChange={(_, _display) => this.onAttrFilterChanged(AttrType.Street, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_TypeIcon_Street.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isAttrFilter(AttrType.Party)} onChange={(_, _display) => this.onAttrFilterChanged(AttrType.Party, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_TypeIcon_Party.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isAttrFilter(AttrType.Cute)} onChange={(_, _display) => this.onAttrFilterChanged(AttrType.Cute, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_TypeIcon_Cute.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isAttrFilter(AttrType.Cool)} onChange={(_, _display) => this.onAttrFilterChanged(AttrType.Cool, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_TypeIcon_Cool.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isAttrFilter(AttrType.Elegant)} onChange={(_, _display) => this.onAttrFilterChanged(AttrType.Elegant, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_TypeIcon_Elegant.png"
                                        />} />
                            </FormGroup>
                        </FormControl>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend" sx={{ color: 'rgba(255, 255, 255, 0.6)' }}>{tran4ds('card_filter-tool_filter_djset')}</FormLabel>
                            <FormGroup row>
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isDjUnitFilter(DjUnitType.MMD)}
                                            onChange={(_, _display) => this.onDjUnitFilterChanged(DjUnitType.MMD, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_DjUnitIcon_MMD.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isDjUnitFilter(DjUnitType.PP)}
                                            onChange={(_, _display) => this.onDjUnitFilterChanged(DjUnitType.PP, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_DjUnitIcon_PP.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isDjUnitFilter(DjUnitType.PM)}
                                            onChange={(_, _display) => this.onDjUnitFilterChanged(DjUnitType.PM, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_DjUnitIcon_PM.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isDjUnitFilter(DjUnitType.HA)}
                                            onChange={(_, _display) => this.onDjUnitFilterChanged(DjUnitType.HA, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_DjUnitIcon_HA.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isDjUnitFilter(DjUnitType.LND)}
                                            onChange={(_, _display) => this.onDjUnitFilterChanged(DjUnitType.LND, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_DjUnitIcon_LND.png"
                                        />} />
                                <FormControlLabel4Icon
                                    control={
                                        <Switch
                                            checked={this.isDjUnitFilter(DjUnitType.LL)}
                                            onChange={(_, _display) => this.onDjUnitFilterChanged(DjUnitType.LL, _display)} />
                                    }
                                    label={
                                        <Avatar4CardAttrIcon
                                            srcSet="/db/d4dj/images/ab/_/CharaIcon_DjUnitIcon_LL.png"
                                        />} />
                            </FormGroup>
                        </FormControl>
                        <Box sx={{ pt: 2 }}>
                            <TextField fullWidth label={tran4ds('card_filter-tool_filter_name')} variant="outlined" value={this.nameFilter} onChange={this.onNameFilterChanged} />
                        </Box>
                    </AccordionDetails>
                </Accordion>
                <Accordion TransitionProps={{ unmountOnExit: true }}>
                    <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                        <Typography>{tran4ds('card_filter-tool_settings-sort')}</Typography>
                    </AccordionSummary>
                    <AccordionDetails>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend">{tran4ds('card_filter-tool_sort_types')}</FormLabel>
                            <RadioGroup
                                row
                                value={this.sortType}
                                onChange={this.onSortTypeChanged}>
                                <FormControlLabel value={SortType.None} control={<Radio />} label={tran4ds('card_filter-tool_sort_type-0')} />
                                <FormControlLabel value={SortType.Rarity} control={<Radio />} label={tran4ds('card_filter-tool_sort_type-5')} />
                                <FormControlLabel value={SortType.Ability_H} control={<Radio />} label={tran4ds('card_filter-tool_sort_type-43')} />
                                <FormControlLabel value={SortType.Ability_T} control={<Radio />} label={tran4ds('card_filter-tool_sort_type-44')} />
                                <FormControlLabel value={SortType.Ability_P} control={<Radio />} label={tran4ds('card_filter-tool_sort_type-45')} />
                                <FormControlLabel value={SortType.Ability_A} control={<Radio />} label={tran4ds('card_filter-tool_sort_type-48')} />
                                <FormControlLabel value={SortType.FavoriteCount} control={<Radio />} label={tran4ds('card_filter-tool_sort_type-101')} />
                            </RadioGroup>
                        </FormControl>
                        <FormControl component="fieldset" fullWidth>
                            <FormLabel component="legend">{tran4ds('card_filter-tool_sort_sorting')}</FormLabel>
                            <RadioGroup
                                row
                                value={this.isSortUp}
                                onChange={this.onSortUpChanged}>
                                <FormControlLabel value={true} control={<Radio />} label={tran4ds('card_filter-tool_sort_sort-up')} />
                                <FormControlLabel value={false} control={<Radio />} label={tran4ds('card_filter-tool_sort_sort-down')} />
                            </RadioGroup>
                        </FormControl>
                    </AccordionDetails>
                </Accordion>
                <div className="text-muted text-end">{tran4ds('card_filter-tool_result-count')}: {this.state.result_count}</div>
                <Backdrop
                    sx={{ color: '#fff', zIndex: (theme) => theme.zIndex.drawer + 1 }}
                    open={this.state.isLoading}
                >
                    <CircularProgress color="inherit" />
                </Backdrop>
            </ThemeProvider>
        )
    }

    @action
    onCardAbilityDisplaySettingsChanged = (type: CardAbilityType, display: boolean) => {
        let newSet = this.state.display_settings.card_ability;
        switch (type) {
            case CardAbilityType.Heart:
                newSet.heart = display;
                break;
            case CardAbilityType.Physical:
                newSet.physical = display;
                break;
            case CardAbilityType.Technical:
                newSet.technical = display;
                break;
            case CardAbilityType.Total:
                newSet.total = display;
                break;
        }
        this.SetLoading(true);
        this.setState({
            display_settings: {
                card_ability: newSet
            }
        }, () => {
            setTimeout(() => {
                this.onDisplaySettingsChanged();
                this.SetLoading(false);
            }, 100);
        })
    }

    @computed
    isRarityFilter(type: RarityType) {
        if (this.state.filter.rarity.includes(type)) {
            return true;
        }
        return false;
    }

    @computed
    isAttrFilter(type: AttrType) {
        if (this.state.filter.attr.includes(type)) {
            return true;
        }
        return false;
    }

    @computed
    isDjUnitFilter(type: DjUnitType) {
        if (this.state.filter.dj_unit.includes(type)) {
            return true;
        }
        return false;
    }

    @computed
    get nameFilter() {
        return this.state.filter.name;
    }

    @computed
    get sortType() {
        return this.state.sortBy;
    }

    @computed
    get isSortUp() {
        return this.state.sortUp;
    }

    onRarityFilterChanged = (type: RarityType, display: boolean) => {
        let newSet = this.state.filter;
        if (display) {
            if (!newSet.rarity.includes(type)) {
                newSet.rarity.push(type);
            }
        } else {
            if (newSet.rarity.includes(type)) {
                const _i = newSet.rarity.indexOf(type);
                newSet.rarity.splice(_i, 1);
            }
        }
        this.SetLoading(true);
        this.setState({
            filter: newSet
        }, () => {
            setTimeout(() => {
                this.onFilterChanged();
                this.SetLoading(false);
            }, 100);
        })
    }

    onAttrFilterChanged = (type: AttrType, display: boolean) => {
        let newSet = this.state.filter;
        if (display) {
            if (!newSet.attr.includes(type)) {
                newSet.attr.push(type);
            }
        } else {
            if (newSet.attr.includes(type)) {
                const _i = newSet.attr.indexOf(type);
                newSet.attr.splice(_i, 1);
            }
        }
        this.SetLoading(true);
        this.setState({
            filter: newSet
        }, () => {
            setTimeout(() => {
                this.onFilterChanged();
                this.SetLoading(false);
            }, 100);
        })
    }

    onDjUnitFilterChanged = (type: DjUnitType, display: boolean) => {
        let newSet = this.state.filter;
        if (display) {
            if (!newSet.dj_unit.includes(type)) {
                newSet.dj_unit.push(type);
            }
        } else {
            if (newSet.dj_unit.includes(type)) {
                const _i = newSet.dj_unit.indexOf(type);
                newSet.dj_unit.splice(_i, 1);
            }
        }
        this.SetLoading(true);
        this.setState({
            filter: newSet
        }, () => {
            setTimeout(() => {
                this.onFilterChanged();
                this.SetLoading(false);
            }, 100);
        })
    }

    onNameFilterChanged = (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
        const val = event.target.value;
        let newSet = this.state.filter;
        if (val && val.length > 0) {
            let newSet = this.state.filter;
            newSet.name = val;
        } else {
            newSet.name = null;
        }
        this.SetLoading(true);
        this.setState({
            filter: newSet
        }, () => {
            setTimeout(() => {
                this.onFilterChanged();
                this.SetLoading(false);
            }, 100);
        })
    }

    onSortTypeChanged = (event: React.ChangeEvent<HTMLInputElement>, value: string) => {
        let _type = Number(value) as SortType;
        this.SetLoading(true);
        this.setState({
            sortBy: _type
        }, () => {
            setTimeout(() => {
                this.onSortChanged();
                this.SetLoading(false);
            }, 100);
        })
    }

    onSortUpChanged = (event: React.ChangeEvent<HTMLInputElement>, value: string) => {
        let _val = value == 'true';
        this.SetLoading(true);
        this.setState({
            sortUp: _val
        }, () => {
            setTimeout(() => {
                this.onSortChanged();
                this.SetLoading(false);
            }, 100);
        })
    }

    @action
    onFilterChanged = () => {
        var result_count = 0;
        each(this.state.cardDivs, (_, cardDiv) => {
            let display = true;
            if (display && this.state.filter.rarity.length > 0) {
                const _r = cardDiv.card?.cardRarityType;
                if (_r === undefined || !this.isRarityFilter(_r)) {
                    display = false;
                }
            }
            if (display && this.state.filter.attr.length > 0) {
                const _r = cardDiv.card?.cardAttrType;
                if (_r === undefined || !this.isAttrFilter(_r)) {
                    display = false;
                }
            }
            if (display && this.state.filter.dj_unit.length > 0) {
                const _r = cardDiv.card?.cardDjUnitType;
                if (_r === undefined || !this.isDjUnitFilter(_r)) {
                    display = false;
                }
            }
            if (display && this.nameFilter != null) {
                const _r = cardDiv.card?.cardName;
                if (_r === undefined || _r === null || !_r.toLocaleUpperCase().includes(this.nameFilter.toLocaleUpperCase())) {
                    display = false;
                }
            }

            if (!display) {
                cardDiv.Hide();
            } else {
                cardDiv.Show();
                result_count++;
            }
        })
        this.setState({
            result_count: result_count
        })
        this.onSortChanged() // reset sort order
    }

    @action
    onDisplaySettingsChanged = () => {
        each(this.state.cardDivs, (_, cardDiv) => {
            /*
            cardDiv.SetCardAbilityDisplay(CardAbilityType.Heart, this.state.display_settings.card_ability.heart);
            cardDiv.SetCardAbilityDisplay(CardAbilityType.Physical, this.state.display_settings.card_ability.physical);
            cardDiv.SetCardAbilityDisplay(CardAbilityType.Technical, this.state.display_settings.card_ability.technical);
            cardDiv.SetCardAbilityDisplay(CardAbilityType.Total, this.state.display_settings.card_ability.total);
            */
            cardDiv.SetCardAbilityDisplayV2(this.state.display_settings.card_ability);
        })
    }

    @action
    onSortChanged = () => {
        const _type = this.sortType
        let sorted = this.state.cardDivs.filter(cardDiv => cardDiv.IsShow);
        let func: any = null;
        switch (_type) {
            case SortType.None:
                break;
            case SortType.Rarity:
                func = (a: CardListDivModel, b: CardListDivModel) => {
                    return (a.card?.getCardRarity ?? 0) - (b.card?.getCardRarity ?? 0)
                }
                break;
            case SortType.Ability_H:
                func = (a: CardListDivModel, b: CardListDivModel) => {
                    return a.GetCardAbility(CardAbilityType.Heart) - b.GetCardAbility(CardAbilityType.Heart)
                }
                break;
            case SortType.Ability_T:
                func = (a: CardListDivModel, b: CardListDivModel) => {
                    return a.GetCardAbility(CardAbilityType.Technical) - b.GetCardAbility(CardAbilityType.Technical)
                }
                break;
            case SortType.Ability_P:
                func = (a: CardListDivModel, b: CardListDivModel) => {
                    return a.GetCardAbility(CardAbilityType.Physical) - b.GetCardAbility(CardAbilityType.Physical)
                }
                break;
            case SortType.Ability_A:
                func = (a: CardListDivModel, b: CardListDivModel) => {
                    return a.GetCardAbility(CardAbilityType.Total) - b.GetCardAbility(CardAbilityType.Total)
                }
                break;
            case SortType.FavoriteCount:
                func = (a: CardListDivModel, b: CardListDivModel) => {
                    return a.favoriteCount - b.favoriteCount;
                }
                break;
        }
        if (func != null) {
            sorted.sort(func);
        }
        if (!this.isSortUp) {
            sorted.reverse();
        }
        each(sorted, (index, cardDiv) => {
            cardDiv.Order(index);
        })
    }

    @action
    SetLoading(s: boolean) {
        this.setState({
            isLoading: s
        })
    }
}