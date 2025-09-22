export default class UserStateObserver {
    constructor() {
        $(document)
            .on('ajax:success', '.js-logout-link', this.handleUserLogout);
    }

    logout() {
        localStorage.clear();

        location.reload();
    }

    private readonly handleUserLogout = (event: JQuery.TriggeredEvent<unknown, unknown, HTMLElement, unknown>) => {
        this.logout();
    };
}