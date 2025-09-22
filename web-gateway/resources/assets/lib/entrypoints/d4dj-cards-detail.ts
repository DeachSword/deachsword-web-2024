
import CardDetailModel from 'models/d4dj/card-detail-model';
import core from 'ds-core-singleton';
import * as ReactDOM from 'react-dom';
/* 
core.reactTurbolinks.registerModels('cardDetail', () => {
    const cardDetailModel = new CardDetailModel();

    core.reactTurbolinks.register('card-detail--display-lv', (container: HTMLElement) => cardDetailModel.renderLv());
    core.reactTurbolinks.register('card-detail--div-ext_lv', (container: HTMLElement) => cardDetailModel.renderExtLv());
    core.reactTurbolinks.register('card-detail--display-lv_range', (container: HTMLElement) => cardDetailModel.renderLvRange());
    core.reactTurbolinks.register('card-detail--div-ability', (container: HTMLElement) => cardDetailModel.renderMaxParameters());
    core.reactTurbolinks.register('card-detail--div-skill', (container: HTMLElement) => cardDetailModel.renderSkillDiv());
    core.reactTurbolinks.register('card-detail--div-main', (container: HTMLElement) => cardDetailModel.renderMainDiv());
    cardDetailModel.fetchAllCardDiv();
})
 */
core.reactTurbolinks.register('card-detail--div-main', (container: HTMLElement, newBody: HTMLElement) => {
    
    const cardDetailModel = new CardDetailModel();

    $(newBody).find('.js-react--card-detail--display-lv').each((_, _container) => {
        ReactDOM.render(cardDetailModel.renderLv(), _container);
    });
    $(newBody).find('.js-react--card-detail--display-lv_range').each((_, _container) => {
        ReactDOM.render(cardDetailModel.renderLvRange(), _container);
    });
    $(newBody).find('.js-react--card-detail--div-ext_lv').each((_, _container) => {
        ReactDOM.render(cardDetailModel.renderExtLv(), _container);
    });
    $(newBody).find('.js-react--card-detail--div-ability').each((_, _container) => {
        ReactDOM.render(cardDetailModel.renderMaxParameters(), _container);
    });
    $(newBody).find('.js-react--card-detail--div-skill').each((_, _container) => {
        ReactDOM.render(cardDetailModel.renderSkillDiv(), _container);
    });
    cardDetailModel.fetchAllCardDivByContainer(newBody);
    cardDetailModel.restoreStateFromUrl();
    return cardDetailModel.renderMainDiv()
});
