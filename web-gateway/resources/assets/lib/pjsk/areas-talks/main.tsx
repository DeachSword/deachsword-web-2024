import { makeObservable,observable } from "mobx";
import { Avatar,Button,Card,CardActionArea,CardContent,CardMedia,Dialog,DialogActions,DialogContent,DialogContentText,DialogTitle,Divider,Skeleton,Stack,TextField,ThemeProvider } from "@mui/material";
import { observer } from "mobx-react";
import React from "react";
import { darkTheme } from "utils/common";
import Controller,{ InitState } from "./controller";
import PrskComments from "components/prsk-comment";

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
            <ThemeProvider theme={darkTheme} >
                <Stack spacing={2} className="SekaiWorlds" component={"section"}>
                    <section className="SekaiWorld">
                        <h3>Talks</h3>
                        {this.renderWithOverlay(InitState.InitData,this.renderTalkMaps())}
                    </section>
                </Stack>
                {this.renderCurrTalkMap()}
            </ThemeProvider>
        );
    }

    renderTalkMaps() {
        if(this.controller.TalkMapDatas===undefined) return <>沒有資料</>;
        return <Stack
            spacing={{ xs: 1,sm: 2 }}
            direction="row"
            useFlexGap
            sx={{ flexWrap: 'wrap' }}
        >
            {Object.keys(this.controller.TalkMapDatas).map((id) => {
                const data=this.controller.TalkMapDatas![id];
                const images=data.svgs;
                const messages=data.summarys.map((summary) => {
                    return {
                        name: summary.character_name,
                        msgs: summary.messages
                    }
                });

                return <Card key={id} style={{ flex: "1 1 24rem" }}>
                    <CardActionArea style={{ height: "100%" }} onClick={() => this.controller.OnTalkMapClick(id)}>
                        <CardMedia dangerouslySetInnerHTML={{ __html: images }} />
                        <CardContent
                            sx={{
                                display: 'grid',
                                gap: 1,
                                padding: "1rem",
                                fontSize: "12px",
                                gridTemplateColumns: "auto 1fr",
                                gridGap: "0.1rem 1.5rem",
                            }}
                        >
                            {messages.map((item,idx) => (
                                <React.Fragment key={idx}>
                                    {item.msgs.map((msg,msgIdx) => (
                                        <>
                                            <strong>{msgIdx===0? item.name:''}{msgIdx===0? ':':''}</strong>
                                            <span>{msg}</span>
                                        </>
                                    ))}
                                </React.Fragment>
                            ))}
                        </CardContent>
                    </CardActionArea>
                </Card>;
            })}
        </Stack>;
    }

    renderCurrTalkMap() {
        const map=this.controller.CurrTalkMapData;
        const scenario=this.controller.CurrTalkScenarioData;

        if(!scenario) {
            return <Dialog fullWidth maxWidth={"lg"} open={this.controller.CurrTalkMapId!==undefined} onClose={() => this.controller.OnTalkMapClose()}>
                {this.renderWithOverlay(InitState.InitScenarioData,<DialogContentText>沒有資料</DialogContentText>)}
            </Dialog>;
        }

        // 將對話按角色分組
        const groupedTalks: Array<{
            character: any;
            display_name: string;
            messages: string[];
        }>=[];

        scenario.talks.forEach(item => {
            const lastGroup=groupedTalks[groupedTalks.length-1];

            if(lastGroup&&lastGroup.display_name===item.display_name) {
                // 同一個角色，添加到現有組
                lastGroup.messages.push(item.text);
            } else {
                // 新角色，創建新組
                groupedTalks.push({
                    character: item.characters[0],
                    display_name: item.display_name,
                    messages: [item.text]
                });
            }
        });
        const cmt=this.controller.TalkComment;

        const node=this.renderWithOverlay(InitState.InitScenarioData,
            <>
                <DialogContent sx={{ paddingBottom: 0 }}>
                    <DialogContentText sx={{
                        display: 'grid',
                        gap: 1,
                        padding: "1rem",
                        fontSize: "12px",
                        gridTemplateColumns: "auto 1fr",
                        gridGap: "0.1rem 1.5rem",
                        alignItems: "center"
                    }}>
                        {groupedTalks.map((group,groupIdx) => (
                            <React.Fragment key={groupIdx}>
                                <div
                                    style={{
                                        display: "flex",
                                        alignItems: "center",
                                        flexDirection: "column",
                                    }}
                                >
                                    <Avatar
                                        alt={group.display_name}
                                        src={this.controller.GetCharacterIcon(group.character)}
                                    />
                                    <strong>{group.display_name}</strong>
                                </div>
                                <div style={{ display: "flex",flexDirection: "column",gap: "0.5rem" }}>
                                    {group.messages.map((message,msgIdx) => (
                                        <span key={msgIdx}>{message}</span>
                                    ))}
                                </div>
                                {groupIdx<groupedTalks.length-1&&(
                                    <>
                                        <Divider sx={{ gridColumn: "1 / -1",my: 1 }} />
                                    </>
                                )}
                            </React.Fragment>
                        ))}
                    </DialogContentText>
                </DialogContent>
                {cmt? <PrskComments cmts={cmt} api_paths={this.controller.settings.end_point} />:null}
            </>);
        return <Dialog fullWidth maxWidth={"lg"} scroll="body" open={this.controller.CurrTalkMapId!==undefined} onClose={() => this.controller.OnTalkMapClose()}>
            {node}
        </Dialog>;
    }

    renderWithOverlay(clear_state: InitState,el: React.JSX.Element) {
        return this.controller.CurrInitState>clear_state? (
            el
        ):(
            <Skeleton
                variant="rounded"
                width={"100%"}
                height={"26rem"}
                sx={{
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    textAlign: "center"
                }}
            >
                數據載入中...
            </Skeleton>
        );
    }

    componentDidUpdate(prevProps: Readonly<Props>,prevState: Readonly<{}>,snapshot?: any): void {
        if(this.controller.TalkMapDatas!==undefined&&Object.keys(this.controller.TalkMapDatas).length>0) {
            window.lazyLoad4SvgInstance.update();
        }
    }

}