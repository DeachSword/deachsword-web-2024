
import { makeObservable,observable } from "mobx";
import { observer } from "mobx-react";
import React from "react";
import SlDetails from '@shoelace-style/shoelace/dist/react/details';
import SlSplitPanel from '@shoelace-style/shoelace/dist/react/split-panel';
import SlDivider from '@shoelace-style/shoelace/dist/react/divider';
import Controller from "./controller";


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
        return null;
    }

    renderDummy() {
        return (
            <section className="歌を歌うのは 寂しいから">
                <section className="目を閉じるのは 聞きたいから">
                    <div className="歌を歌うのは">
                        <h1>{this.controller.getSongName}</h1>
                        <SlDivider style={{ '--spacing': '1.75rem' } as React.CSSProperties} ></SlDivider>
                        <div className="風を読むのは あなたを">
                            <div className="少しでも近くに 感じたいから">
                                <div>藝術家</div>
                                <div>{this.controller.getArtistName}</div>
                                <div>作詞</div>
                                <div>{this.controller.getSakukyokuName}</div>
                                <div>作詞</div>
                                <div>{this.controller.getSyuukyokuName}</div>
                            </div>
                        </div>
                    </div>
                </section>
                <section className="目を閉じるのは 聞きたいから">
                    <div className="歌を歌うのは">
                        <h3>Rankings</h3>
                        <div className="風を読むのは あなたを">
                        </div>
                    </div>
                </section>
            </section>
        );
    }
}