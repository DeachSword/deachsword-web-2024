
base_url = '/db/d4dj'

route = (path) -> base_url + path

xhrerr = (r) ->
    reply = "暫時無法完成此動作"
    switch r.status
        when 401, 403
            reply = "尚未登入"
        else
            reply = if r.responseJSON then r.responseJSON['message'] else reply
    $.notify {
        message: reply
    }, {
        type: 'danger'
    }

export {
    route,
    xhrerr,
}