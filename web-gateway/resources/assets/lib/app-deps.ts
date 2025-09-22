
import CurrentUserJson from 'interfaces/current-user-json';
import 'jquery-ujs';
import 'timeago/jquery.timeago.js';
import 'qtip2/dist/jquery.qtip.js';
import * as moment from 'moment';
import { configure as mobxConfigure } from 'mobx';
import Turbolinks from 'turbolinks';

// partial qtip2 typings
interface QTip2 {
  (...args: unknown[]): any;
  (method: 'api'): QTip2Api | undefined;
}

interface QTip2Api {
  destroy(immediate?: boolean): QTip2Api;
  hide(): QTip2Api;
  set(...args: unknown[]): QTip2Api;
  tooltip?: HTMLElement;
}

declare global {
  interface JQuery {
    qtip: QTip2;
  }

  interface HTMLElement {
    _tooltip?: string;
  }

  interface Window {
    $: JQueryStatic;
    currentUser: CurrentUserJson;
    jQuery: JQueryStatic;
    moment: any;
    Turbolinks: Turbolinks;
  }
}

window.$ = $;
window.jQuery = $;
window.moment = moment;
window.Turbolinks = Turbolinks;

mobxConfigure({
  computedRequiresReaction: true,
});