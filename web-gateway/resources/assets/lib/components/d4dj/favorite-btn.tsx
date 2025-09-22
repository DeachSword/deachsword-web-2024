import { Button, Tooltip } from "@mui/material";
import * as React from "react";

import FavoriteIcon from '@mui/icons-material/Favorite';
import FavoriteBorderIcon from '@mui/icons-material/FavoriteBorder';
import { tran4ds } from "utils/i18n";

interface Props {
    favCount: number;
    canFav: boolean;
    isFav: boolean;
    onClick?: any;
}

interface State {
    fav_count: number;
    can_fav: boolean;
    is_fav: boolean;
    callback: any
}


export default class FavoriteBtn extends React.Component<Props> {
    state: State;

    constructor(props: Props) {
        super(props);

        this.state = {
            is_fav: props.isFav,
            can_fav: props.canFav,
            fav_count: props.favCount,
            callback: props.onClick
        }
    }

    render() {
        return <Tooltip title={tran4ds('fav-btn_card')} arrow placement="top">
            <Button
                variant={this.state.is_fav ? "contained" : "outlined"}
                startIcon={this.state.is_fav ? <FavoriteIcon /> : <FavoriteBorderIcon />}
                onClick={() => this.state.callback(this)}
                disabled={!this.state.can_fav}
                color={this.state.is_fav ? "error" : "primary"}
            >
                {this.state.fav_count}
            </Button>
        </Tooltip>
    }
}