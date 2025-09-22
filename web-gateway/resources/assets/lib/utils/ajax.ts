import { tran4ds } from "./i18n";
import { present } from "./string";

declare global {
    interface JQueryStatic {
        notify(...args: any): any;
    }
}

interface CommonErrorJson {
    code?: number;
    message?: string;
    result?: string;
}

const aroute=(a: { [key: string]: string },t: string,p?: { [key: string]: string|number }) => {
    let n=t in a? a[t]:t;
    if(p) {
        Object.keys(p).forEach(key => {
            const _k=`:${key}`;
            if(n.includes(_k)) {
                n=n.replace(_k,p[key]? p[key].toString():'');
            }
        })
    }
    return n;
}

export const onXhrError=(xhr: JQuery.jqXHR,status: string) => {
    if(status==='abort') return;
    let reply=xhrErrorMessage(xhr);
    switch(xhr.status) {
        case 401:
        case 403:
            break;
        case 429:
            break;
        default:
            break;
    }

    $.notify({
        message: reply
    },{
        type: 'danger',
        placement: {
            from: "top",
            align: "right"
        },
        delay: 5000
    })
};

export function xhrErrorMessage(xhr?: JQuery.jqXHR) {
    if(xhr==null||xhr.responseJSON==null) {
        return tran4ds('errors.unknown');
    }

    const json=xhr.responseJSON as CommonErrorJson;
    if(json.result!=null&&json.result=='server eor') {
        return `Failed! Server responsed code ${json.code}: ${json.message}.`;
    }

    let message=json.result??json.message??'';
    if(!present(message)) {
        const errorKey=`errors.codes.http-${xhr.status}`;
        message=tran4ds(errorKey);
        if(message===errorKey) {
            message=tran4ds('errors.unknown');
        }
    }

    return message;
}

export { aroute };