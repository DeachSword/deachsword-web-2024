
import CardListModel from 'models/d4dj/card-list-model';
import core from 'ds-core-singleton';

core.reactTurbolinks.register('card-list_filter_tool', (container: HTMLElement) => {
    const cardListModel = new CardListModel();
    cardListModel.fetchAllCardDiv();
    return cardListModel.initCardFilterTool()
});