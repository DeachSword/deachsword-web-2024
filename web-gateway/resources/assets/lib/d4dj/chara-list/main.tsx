import { makeObservable, observable } from "mobx";
import { observer } from "mobx-react";
import * as React from "react";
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

        this.controller = new Controller(this.props.container, this.props.newBody);
        this.controller.FavSelf // no way

        makeObservable(this);
    }

    render() {
        return null;
    }

}