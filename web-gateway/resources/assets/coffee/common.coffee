
import * as ReactDOM from 'react-dom/client'

base_url = '/db/d4dj'

route = (path) -> base_url + path

xhrerr = (r) ->
    reply = "暫時無法完成此動作"
    switch r.status
        when 401, 403
            reply = "令牌已失效, 請重新載入頁面"
        when 429
            reply = "可憐哪, 暫時無法請求服務"
        else
            reply = if r.responseJSON then r.responseJSON['message'] else reply
    $.notify {
        message: reply
    }, {
        type: 'danger'
    }

createReactElementByName = (div_id, rDom) ->
    els = window.newBody.querySelector ".#{div_id}"
    for el in els
        root = ReactDOM.createRoot el
        root.render rDom

createReactElementById = (div_id, rDom) ->
    root = ReactDOM.createRoot window.newBody.querySelector "##{div_id}"
    root.render rDom

eachNewBody = (q) ->
    return $(window.newBody).find(q)

export {
    route,
    xhrerr,
    createReactElementById,
    eachNewBody
}