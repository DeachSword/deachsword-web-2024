
import { makeObservable } from 'mobx';
import { observer } from 'mobx-react';
import * as React from 'react';

import { Slider } from '@mui/material';

interface CardDivs {
    [index: number]: any;
}

interface FilterSetting {
    star: number;
    type: number;
}

interface Props {
}

interface CardDetailSettings {
    card_lv: number;
}

@observer
export default class CardDetailModel3 extends React.Component<Props, CardDetailSettings> {
    state: CardDetailSettings;


    constructor(props: Props) {
        super(props);

        this.state = {
            card_lv: 1,
        };
        // makeObservable(this);
    }

    render() {
        return false;
    }

    renderLv = () => (
        <>
            {this.state.card_lv}
        </>
    );

    renderLvRange() {
        return (
            <><Slider
                defaultValue={this.state.card_lv}
                aria-label="Default"
                valueLabelDisplay="auto"

                onChange={this.handleLvRangeChange}
                min={1}
                max={60} /><button onClick={()=>this.setState({ card_lv: 2 })}>+</button></>
        );
    }

    private readonly handleLvRangeChange = (event: Event, newValue: number | number[]) => {
        if (!(newValue instanceof Array)) {
            if(this.state.card_lv !== newValue) {
                this.setState({ card_lv: newValue });
                console.log(`${newValue} => ${this.state.card_lv}`)
                
            }
        }
    }

    componentDidUpdate(prevProps: Props){
        console.log(`componentDidUpdate: ${this.state.card_lv}`)
    }
}