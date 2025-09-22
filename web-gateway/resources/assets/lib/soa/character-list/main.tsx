import { ThemeProvider } from "@emotion/react";
import { Accordion, AccordionDetails, AccordionSummary, Box, CardMedia, FormControlLabel, Stack, Switch, Typography } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import React from "react";
import { VirtuosoGrid } from "react-virtuoso";
import { darkTheme } from "utils/common";
import Controller from "./controller";
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import { renderVersionInfo } from "soa/common";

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
                        {this.renderCharacters()}
                    </Stack>
                </Box>
            </ThemeProvider>
        );
    }

    renderCharacters() {
        let characters = this.controller.characters;
        let names = this.controller.characterNames;
        return <Box component="section" sx={{ p: 1 }} className="bg-rose-900 rounded">
            <Stack spacing={1}>
                <Typography component="h4" className="text-xl font-bold">Characters</Typography>
                <Box>
                    <Accordion className="bg-rose-800 rounded">
                        <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                            <Typography>Filter</Typography>
                        </AccordionSummary>
                        <AccordionDetails>
                            {names.map((n) => {
                                return <FormControlLabel
                                    control={
                                        <Switch
                                            checked={this.controller.isNameFilter(n)} onChange={(_, _display) => this.controller.onNameFilterChanged(n, _display)} />
                                    }
                                    label={n} />
                            })}
                        </AccordionDetails>
                    </Accordion>
                    <Typography component="h5" className="text-sm text-end">results: {characters.length}</Typography>
                </Box>
                <Box className="bg-rose-800 rounded">
                    <VirtuosoGrid
                        style={{ height: 550, width: '100%' }}
                        data={characters}
                        listClassName="grid gap-2 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 items-stretch"
                        itemClassName="h-64 p-2 bg-rose-700 rounded"
                        itemContent={(index, character) => (
                            <a href={character.url}>
                                <Stack spacing={1}>
                                    <CardMedia
                                        component="img"
                                        sx={{ width: '100%' }}
                                        src={character.img}
                                        alt={character.name}
                                    />
                                    <Typography component="div" className="text-sm">{character.name}</Typography>
                                </Stack>
                            </a>
                        )}
                        overscan={200}
                    />
                </Box>
            </Stack>
        </Box>;
    }
}