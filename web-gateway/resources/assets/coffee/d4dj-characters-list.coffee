import { route, xhrerr } from "./common.coffee"

import * as React from 'react'
import { parseJson } from '../lib/utils/json'
import CharaListModel from '../lib/models/d4dj/chara-list-model'


favouriteXhr = null
favouriteDivs = {}
charaListModel = new CharaListModel()

state = {
    favcount: charaListModel.FavCount,
    favourited: charaListModel.FavSelf ,
    canFavorite: charaListModel.CanFav,
}

toggleFavourite = (character_id) ->
    favouriteXhr = $.ajax {
        url: charaListModel.GetFavUrl4CharaId(character_id)
        method: 'post'
        dataType: 'json'
        beforeSend: (xhr) ->
            xhr.setRequestHeader "X-CSRF-TOKEN", $('meta[name="csrf-token"]').attr('content')
        data: {
            action: if state.favourited.includes(character_id) then 'unfavourite' else 'favourite'
        }
    }
    .done (data) ->
        result = data.result
        state.favcount[character_id] = result.favouriteCount
        isFavorite = true
        if state.favourited.includes(character_id)
            isFavorite = false
            state.favourited = state.favourited.filter (item) ->
                return item != character_id
        else
            state.favourited.push character_id
        $.publish "characters:favourite:update"
        $.notify {
            message: if isFavorite then "成功收藏!" else '已取消收藏;;'
        }, {
            type: if isFavorite then 'success' else 'info'
        }
    .fail (xhr, status) ->
        if status == 'abort'
            return
        xhrerr xhr

onClickFavourite = () ->
    $.publish 'characters:favourite:toggle'

onFavouriteCountUpdated = () ->
    $.each favouriteDivs, (_id, _div) ->
        $(_div).children("span[name^='favourite-count']")
            .each () ->
                _favcount = state.favcount[_id]

                $(this).html ->
                    _favcount ? 0
        if state.favourited.includes _id
            $(this).removeClass "btn-primary"
            $(this).addClass "btn-danger"
        else
            $(this).addClass "btn-primary"
            $(this).removeClass "btn-danger"

$.subscribe "characters:favourite:toggle", toggleFavourite
$.subscribe "characters:favourite:update", onFavouriteCountUpdated

$("[id^='characters-']")
  .filter () ->
    return this.id.match(/characters-[0-9]+-favourite/)
  .each ( index ) ->
    _id = this.id.match(/characters-([0-9]+)-favourite/)[1]
    favouriteDivs[_id] = this
    $.publish "characters:favourite:update"
    if state.canFavorite
        $(this).click () ->
            $.publish "characters:favourite:toggle", [_id]
        $(this).removeClass "disabled"