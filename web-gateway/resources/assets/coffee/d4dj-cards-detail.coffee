
fetchAllCardDiv = (cardDetailModel) ->
    if cardDetailModel != undefined
        eachNewBody '.card--div'
            .each ( index ) ->
                cardDetailModel.addCardHtmlContainer(this)