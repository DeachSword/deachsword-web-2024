# imports
import CardListModel from '../lib/models/d4dj/card-list-model'
import { createReactElementById, eachNewBody } from "./common.coffee"
import * as ReactDOM from 'react-dom'


# vars
el = React.createElement
cardListModel = null


# funcs
Initialized = () ->
    cardListModel = new CardListModel()
    fetchAllCardDiv()
    setupCardFilterTool()
    console.log('cardListModel initialized')

fetchAllCardDiv = () ->
    if cardListModel != undefined
        eachNewBody '.card-list--div'
            .each ( index ) ->
                cardListModel.addCardDivHtmlContainer(this)
        cardListModel.initCardDivController()

setupCardFilterTool = () ->
    if cardListModel != undefined
        createReactElementById 'cards-filter-tool', cardListModel.initCardFilterTool()


# init
Initialized()