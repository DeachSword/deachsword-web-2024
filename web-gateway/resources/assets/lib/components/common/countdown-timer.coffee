import * as React from 'react'
import { div } from 'react-dom-factories'
import { tran4ds } from 'utils/i18n'
el = React.createElement

bn = 'countdown-timer'

export class CountdownTimer extends React.Component
  constructor: (props) ->
    super props

    deadline = moment(@props.deadline)

    @state = {
      deadline: deadline
      diff: Math.max(deadline.diff(), 0)
    }

  componentDidMount: ->
    @timer = setInterval @updateTimer, 1000

  componentWillUnmount: ->
    clearInterval @timer

  updateTimer: =>
    diff = Math.max(@state.deadline.diff(), 0)

    clearInterval @timer if diff == 0

    @setState {
       diff: diff
    }

  render: =>
    diff = @state.diff / 1000

    fields = {
      days: Math.floor(diff / (60 * 60 * 24))
      hours: Math.floor((diff / (60 * 60)) % 24)
      minutes: Math.floor((diff / 60) % 60)
      seconds: Math.floor(diff % 60)
    }

    div className: bn,
      div className: "#{bn}__header", tran4ds "common.time.remaining"
      for field, value of fields
        div key: field, className: "#{bn}__field",
          div className: "#{bn}__digit",
            if value < 10 then "0#{value}" else value
          div className: "#{bn}__label", tran4ds "common.countdown.#{field}"