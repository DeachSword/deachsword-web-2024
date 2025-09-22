# imports
import EventRankingsModel from '../lib/models/d4dj/event-rankings-model'
import { createReactElementById } from "./common.coffee"
import * as ReactDOM from 'react-dom'


# vars
el = React.createElement
eventRankingsModel = null


# funcs
Initialized = () ->
    eventRankingsModel = new EventRankingsModel()
    createReactElementById 'event-rankings--div-main',
        eventRankingsModel.renderMainDiv()


# init
Initialized()