import ReactTurbolinks from "core/react-turbolinks";
import TurbolinksReload from "core/turbolinks-reload";
import CurrentUserJson from "interfaces/current-user-json";
import { action,computed,makeObservable,observable } from "mobx";
import DsAudio from 'core/ds-audio/main';
import Timeago from 'core/timeago';
import UserStateObserver from 'core/user/user-state-observer';
import WindowSize from 'core/window-size';

export default class DsCore {
    @observable currentUser?: CurrentUserJson;
    readonly dsAudio: DsAudio;
    readonly reactTurbolinks: ReactTurbolinks;
    readonly timeago=new Timeago();
    readonly turbolinksReload=new TurbolinksReload();
    readonly userStateObserver;
    readonly windowSize;

    constructor() {
        $(document).on('turbolinks:load.ds-core',this.onPageLoad);

        this.dsAudio=new DsAudio();
        this.reactTurbolinks=new ReactTurbolinks(this.turbolinksReload);
        this.userStateObserver=new UserStateObserver();
        this.windowSize=new WindowSize();

        makeObservable(this);
    }

    private onPageLoad=() => {
        this.setCurrentUser(window.currentUser);
    };

    @computed
    get currentUserOrFail() {
        if(this.currentUser==null) {
            throw new Error('current user is null');
        }

        return this.currentUser;
    }

    @action
    private setCurrentUser=(userOrEmpty: typeof window.currentUser) => {
        const user=userOrEmpty.id==-1? undefined:userOrEmpty;
        /*
        if (user != null) {
            this.dataStore.userStore.update(user);
        }*/
        this.currentUser=user;
    };
}