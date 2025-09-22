import { Button, Dialog, DialogActions, DialogContent, DialogContentText, DialogTitle, Grid, Stack, ThemeProvider } from "@mui/material";
import StoryStepDisplayDiv from "components/d4dj/story-step-display-div";
import { EventRankingsExtendedJson, RaidRankingData } from "interfaces/d4dj/event-rankings-extended-json";
import { Story } from "interfaces/d4dj/story-data";
import { action, computed, makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { darkTheme } from "utils/common";
import { setI18n, tran4ds } from "utils/i18n";
import { parseJson } from "utils/json";
import StoryModel, { StoryCategory } from "./story-model";

interface EventStory {
    seq: number;
    story: Story;
}

interface State {
    storys: EventStory[];
    story_show: number;
    raid_rankings: EventRankingsExtendedJson['raid_rankings'];
}

export default class EventRankingsModel {
    @observable state: State;

    constructor() {
        const eventRankingsExt = parseJson<EventRankingsExtendedJson>('json-event-rankings');
        let storys: EventStory[] = [];
        let raid_rankings: State["raid_rankings"] = null;

        if (eventRankingsExt.story_data.length > 0) {
            eventRankingsExt.story_data.forEach(r => {
                let s = new StoryModel(r.data, eventRankingsExt.ext.is_growth ? StoryCategory.Growth : StoryCategory.Event, r.id)
                storys.push({
                    seq: r.seq,
                    story: s.Story
                });
            })
        }
        if (eventRankingsExt.raid_rankings !== null) {
            raid_rankings = eventRankingsExt.raid_rankings;
        }
        this.state = {
            storys: storys,
            story_show: -1,
            raid_rankings: raid_rankings
        }
        setI18n(eventRankingsExt.i18n);
        makeObservable(this);
    }

    StoryDialog = observer(({ story }: { story: EventStory }) => {
        return <>
            <Button className="h-100 align-items-start" variant="outlined" onClick={() => { this.SetStoryShow(story.seq) }} fullWidth>
                第{story.seq}章 <br />
                {story.story.title}
            </Button>
            <Dialog
                fullWidth
                maxWidth="md"
                open={this.StoryShowIndex == story.seq}
                onClose={() => { this.SetStoryShow(-1) }}
            >
                <DialogTitle>{story.story.title}</DialogTitle>
                <DialogContent>
                    <DialogContentText>
                        {story.story.scene}
                    </DialogContentText>
                    <StoryStepDisplayDiv story={story.story} haveFav={true} forbiddenMsg={tran4ds('event-rankings_story-precondition')} />
                </DialogContent>
                <DialogActions>
                    <Button onClick={() => { this.SetStoryShow(-1) }}>Close</Button>
                </DialogActions>
            </Dialog>
        </>
    })

    CurrentStoryDiv = observer(() => {
        let storys: EventStory[] = [];
        for (let index = 0; index <= this.StoryCount; index++) {
            let _s = this.StoryBySeq(index);
            if (_s !== undefined) {
                storys.push(_s);
            }
        }
        return <section>
            <h3>活動劇情</h3>
            <div className="mx-4">
                <Grid container
                    justifyContent="flex-start"
                    alignItems="stretch"
                    rowSpacing={1} columnSpacing={{ xs: 0, sm: 1 }} className="w-100">
                    {storys.map(story => (
                        <Grid size={{ xs: 12,sm: 6,lg: 4,xl: 3 }}>
                            <this.StoryDialog story={story} />
                        </Grid>
                    ))}
                </Grid>
            </div>
        </section>
    })

    CurrentRaidEventInfo = observer(() => {
        if (this.state.raid_rankings !== null) {
            let bosses = this.state.raid_rankings.bosses;
            let users = this.state.raid_rankings.users;
            return <>
                共討伐 {bosses.length} 隻敵人, 共計 {users.length} 位玩家參與此次討伐任務
            </>
        }
        return null;
    })

    renderMainDiv = () => (
        <ThemeProvider theme={darkTheme}>
            <Stack
                direction="column"
                justifyContent="flex-start"
                alignItems="stretch"
                spacing={1}
            >
                <this.CurrentRaidEventInfo />
                <this.CurrentStoryDiv />
            </Stack>
        </ThemeProvider>
    )

    @computed
    get StoryCount() {
        return this.state.storys.length
    }

    StoryBySeq(seq: number) {
        return this.state.storys.find(r => r.seq === seq);
    }

    @computed
    get StoryShowIndex() {
        return this.state.story_show
    }

    @action
    SetStoryShow(seq: number) {
        this.state.story_show = seq;
    }
}