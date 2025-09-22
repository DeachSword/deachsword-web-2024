

import { makeObservable } from 'mobx';
import { observer } from 'mobx-react';
import * as React from 'react';

interface CardDivs {
    [index: number]: any;
}

interface FilterSetting {
    star: number;
    type: number;
}

interface Props {
    className: string;
    cardDivs: CardDivs
    onUpdate?: (ids: string[]) => void;
}

interface State {
    result_count: number;
    settings: FilterSetting;
}

@observer
export default class CardFilterTool extends React.Component<Props, State> {
    cardIds: string[];
    state: State;


    constructor(props: Props) {
        super(props);

        this.cardIds = [];
        for (let cid in this.props.cardDivs) {
            this.cardIds.push(cid);
        }

        this.state = {
            result_count: this.cardIds.length,
            settings: {
                star: -1,
                type: -1
            }
        };

        makeObservable(this);
    }

    render() {

        let activeBtnClass: string = "btn-success";
        let inactiveBtnClass: string = "btn-primary";
        return (
            <section className={this.props.className}>
                <div>
                    <div>
                        稀有度:
                        <div className="ms-3">
                            <div className="btn-group" role="group">
                                <button type="button" className={"btn " + (this.state.settings.star == -1 ? activeBtnClass : inactiveBtnClass)} data-star="-1" onClick={this.onStarFilterClick}>All</button>
                                <button type="button" className={"btn " + (this.state.settings.star == 1 ? activeBtnClass : inactiveBtnClass)} data-star="1" onClick={this.onStarFilterClick}>1星</button>
                                <button type="button" className={"btn " + (this.state.settings.star == 2 ? activeBtnClass : inactiveBtnClass)} data-star="2" onClick={this.onStarFilterClick}>2星</button>
                                <button type="button" className={"btn " + (this.state.settings.star == 3 ? activeBtnClass : inactiveBtnClass)} data-star="3" onClick={this.onStarFilterClick}>3星</button>
                                <button type="button" className={"btn " + (this.state.settings.star == 4 ? activeBtnClass : inactiveBtnClass)} data-star="4" onClick={this.onStarFilterClick}>4星</button>
                            </div>
                        </div>
                    </div>
                    <div>
                        類別: <div className="btn-group" role="group">
                            <button type="button" className={"btn " + (this.state.settings.type == -1 ? activeBtnClass : inactiveBtnClass)} data-type="-1" onClick={this.onTypeFilterClick}>All</button>
                            <button type="button" className={"btn " + (this.state.settings.type == 1 ? activeBtnClass : inactiveBtnClass)} data-type="1" onClick={this.onTypeFilterClick}>STEREET</button>
                            <button type="button" className={"btn " + (this.state.settings.type == 2 ? activeBtnClass : inactiveBtnClass)} data-type="2" onClick={this.onTypeFilterClick}>PARTY</button>
                            <button type="button" className={"btn " + (this.state.settings.type == 3 ? activeBtnClass : inactiveBtnClass)} data-type="3" onClick={this.onTypeFilterClick}>CUTE</button>
                            <button type="button" className={"btn " + (this.state.settings.type == 4 ? activeBtnClass : inactiveBtnClass)} data-type="4" onClick={this.onTypeFilterClick}>COOL</button>
                            <button type="button" className={"btn " + (this.state.settings.type == 5 ? activeBtnClass : inactiveBtnClass)} data-type="5" onClick={this.onTypeFilterClick}>ELEGANT</button>
                        </div>
                    </div>
                </div>
                <div className="text-muted text-end">result: {this.state.result_count}</div>
            </section>
        );
    }

    private checkCardData(div: any, data: string) {
        var star = parseInt($(div).find(`[name='card-${data}']`).text());
        return star;
    }

    private readonly onStarFilterClick = (e: React.MouseEvent<HTMLButtonElement>) => {
        const target = e.currentTarget;
        const star = parseInt(target.dataset.star!);
        const setting = this.state.settings;
        setting.star = star;
        this.setState({ settings: setting });
        this.onFilterUpdated();
    }

    private readonly onTypeFilterClick = (e: React.MouseEvent<HTMLButtonElement>) => {
        const target = e.currentTarget;
        const type = parseInt(target.dataset.type!);
        const setting = this.state.settings;
        setting.type = type;
        this.setState({ settings: setting });
        this.onFilterUpdated();
    }

    public onFilterUpdated = () => {
        this.cardIds = [];
        for (let cid in this.props.cardDivs) {
            this.cardIds.push(cid);
        }

        const _star = this.state.settings.star;
        const _type = this.state.settings.type;

        // Star Filter
        for (let cid in this.props.cardDivs) {
            if (!this.cardIds.includes(cid)) continue;
            var div = this.props.cardDivs[cid];
            var star2 = this.checkCardData(div, 'star');
            if (_star != -1 && star2 != _star) {
                var _index = this.cardIds.indexOf(cid, 0);
                this.cardIds.splice(_index, 1);
            }
        }

        // Type Filter
        for (let cid in this.props.cardDivs) {
            if (!this.cardIds.includes(cid)) continue;
            var div = this.props.cardDivs[cid];
            var type2 = this.checkCardData(div, 'type');
            if (_type != -1 && type2 != _type) {
                var _index = this.cardIds.indexOf(cid, 0);
                this.cardIds.splice(_index, 1);
            }
        }

        // Update
        for (let cid in this.props.cardDivs) {
            var div = this.props.cardDivs[cid];
            if (this.cardIds.includes(cid)) {
                $(div).parent().show();
            } else {
                $(div).parent().hide();
            }
        }
        this.setState({ result_count: this.cardIds.length });
    }
}