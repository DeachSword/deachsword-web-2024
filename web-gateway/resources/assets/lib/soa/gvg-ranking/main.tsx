import { ThemeProvider } from "@emotion/react";
import { Divider, Stack } from "@mui/material";
import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
import { aroute } from "utils/ajax";
import { soaTheme } from "utils/common";
import { classWithModifiers } from "utils/css";
import { tran4ds } from "utils/i18n";
import Controller from "./controller";
import RankingView from "./ranking-view";


function NavPost({ eventId, link, modifiers, title, subtitle }: { modifiers: string[]; eventId: number | null; link: string; title: string; subtitle: string; }) {
    if (eventId == null) {
        return null;
    }
    return (
        <a
            className={classWithModifiers('page-nav-fancy', modifiers)}
            href={link}
        >
            <div className='page-nav-fancy__label'>
                <div className='page-nav-fancy__subtitle'>
                    {subtitle}
                </div>
                <div className='page-nav-fancy__title'>
                    {title}
                </div>
            </div>
            <div className='page-nav-fancy__icon'>
                <i className='fas fa-chevron-right' />
            </div>
        </a>
    );
}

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
            <ThemeProvider theme={soaTheme} >
                <Stack spacing={2}>
                    <RankingView controller={this.controller} />
                    <div>
                        {this.renderNav()}
                    </div>
                </Stack>
            </ThemeProvider>);
    }

    private renderNav = () => {
        if (this.controller.Navigation == null) {
            return;
        }

        const newerPost = this.controller.Navigation.newer;
        const olderPost = this.controller.Navigation.older;

        return (
            <>
                <NavPost link={aroute(this.controller.state.settings.end_point, 'page.soa.gvg.rankings', { eventId: newerPost ?? "" })} modifiers={['next']} eventId={newerPost} title={tran4ds('soa.gvg-page--info-view--title', { eventId: newerPost ?? "" })} subtitle={tran4ds('soa.gvg-rankings--nav-newer')} />
                {newerPost && olderPost ? <Divider variant="middle" /> : null}
                <NavPost link={aroute(this.controller.state.settings.end_point, 'page.soa.gvg.rankings', { eventId: olderPost ?? "" })} modifiers={['prev']} eventId={olderPost} title={tran4ds('soa.gvg-page--info-view--title', { eventId: olderPost ?? "" })} subtitle={tran4ds('soa.gvg-rankings--nav-older')} />
            </>
        );
    };
}