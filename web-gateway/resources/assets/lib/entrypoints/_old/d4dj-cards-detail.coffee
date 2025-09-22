# imports
import CardDetailModel from '../lib/models/d4dj/card-detail-model'
import { createReactElementById, eachNewBody } from "./common.coffee"
import * as ReactDOM from 'react-dom'


# vars
el = React.createElement
cardDetailModel = null


# funcs
Initialized = () ->
    cardDetailProps = {}
    cardDetailModel = new CardDetailModel()
    createReactElementById 'card-detail--display-lv', cardDetailModel.renderLv()
    createReactElementById 'card-detail--div-ext_lv', cardDetailModel.renderExtLv()
    createReactElementById 'card-detail--display-lv_range',
        cardDetailModel.renderLvRange()
    createReactElementById 'card-detail--div-ability',
        cardDetailModel.renderMaxParameters()
    createReactElementById 'card-detail--div-skill',
        cardDetailModel.renderSkillDiv()
    createReactElementById 'card-detail--div-main',
        cardDetailModel.renderMainDiv()
    
    fetchAllCardDiv()
    console.log('cardDetailModel initialized')

fetchAllCardDiv = () ->
    if cardDetailModel != undefined
        eachNewBody '.card--div'
            .each ( index ) ->
                cardDetailModel.addCardHtmlContainer(this)


# init
Initialized()