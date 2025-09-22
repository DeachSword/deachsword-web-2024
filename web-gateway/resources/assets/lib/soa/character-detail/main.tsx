import { ThemeProvider } from "@emotion/react";
import { IconButton, Stack, Typography } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import React from "react";
import { checkIsLogin, darkTheme } from "utils/common";
import { tran4ds } from "utils/i18n";
import Controller from "./controller";
import FavoriteIcon from '@mui/icons-material/Favorite';
import FavoriteBorderIcon from '@mui/icons-material/FavoriteBorder';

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
            <ThemeProvider theme={darkTheme} >
                <Stack spacing={2}>
                    {this.controller.HasStory ? <section className="soa--chara-story">
                        <Typography variant="h3">{tran4ds("soa.character-detail--story")}</Typography>
                        {this.controller.HasFavorite ? this.Story() : this.unlock4Favorite()}
                    </section> : null}
                    {this.controller.HasCleanStory ? <section className="soa--clean-story">
                        <Typography variant="h3">{tran4ds("soa.character-detail--clean-story")}</Typography>
                        {this.controller.HasFavorite ? this.CleanStory() : this.unlock4Favorite()}
                    </section> : null}
                </Stack>
            </ThemeProvider>
        );
    }

    unlock4Favorite() {
        return <div className="main-page-panel text-center">
            <Typography variant="h5">{tran4ds("soa.character-detail--need-fav")}</Typography>
            <IconButton
                onClick={() => this.controller.doFavoriteCharacter()}
                disabled={!checkIsLogin()}
                color={this.controller.HasFavorite ? "error" : "primary"}
                size="large"
            >
                {this.controller.HasFavorite ? <FavoriteIcon /> : <FavoriteBorderIcon />}
            </IconButton>
        </div>
    }

    Story() {
        return <pre className="text-dark">
            {this.controller.StoryTexts.join("\n\n")}
        </pre>
    }

    CleanStory() {
        return <table className="table table-dark">
            <tbody>
                {this.controller.CleanStorys.map((cleanStory) => {
                    return <tr>
                        <td>
                            <div className="d-flex">
                                <div className="d-flex" style={{ width: "70%" }}>
                                    <div className="soa--clean-story--bubble">
                                        <img className="soa--clean-story--bubble--header" src="/db/sinoalice/jp/images/ab/_/CommonSpeechIconLeft002Image.png" />
                                        <img className="soa--clean-story--bubble--chara" src={this.controller.GetMedia(cleanStory.im)} />
                                        <img className="soa--clean-story--bubble--header-overlay" src="/db/sinoalice/jp/images/ab/_/CommonSpeechIconLeft001Image.png" />
                                    </div>
                                    <div className="soa--clean-story--bubble--body">
                                        <img className="soa--clean-story--bubble--body-img" src="/db/sinoalice/jp/images/ab/_/CommonSpeechBalloonLeft001Image.png" />
                                        <div className="soa--clean-story--bubble--body-txt">
                                            {cleanStory.st}
                                        </div>
                                    </div>
                                </div>
                                <div className="d-flex" style={{ width: "30%", justifyContent: "center" }}>
                                    <div className="js-audio--player w-100"
                                        data-audio-url={this.controller.GetMedia(cleanStory.vo)}>
                                        <div className="js-audio--play">
                                            <div className="soa--clean-story--bubble--voice"></div>
                                            <div className="music-div-container" style={{ backgroundColor: "unset" }}>
                                                <div className="circular-progress circular-progress--jacket">
                                                    <div className="music-div__play">
                                                        <span className="play-button"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                })}
            </tbody>
        </table>
    }
}