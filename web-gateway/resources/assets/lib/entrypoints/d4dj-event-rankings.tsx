
import EventRankingsModel from 'models/d4dj/event-rankings-model';
import core from 'ds-core-singleton';


core.reactTurbolinks.register('event-rankings--div-main', (container: HTMLElement, newBody: HTMLElement) => {
    const eventRankingsModel = new EventRankingsModel();
    return eventRankingsModel.renderMainDiv()
});