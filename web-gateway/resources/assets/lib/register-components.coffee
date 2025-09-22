
import { CountdownTimer } from 'components/common/countdown-timer'

import core from 'ds-core-singleton'
import { createElement } from 'react'


core.reactTurbolinks.register 'countdownTimer', (container) ->
    createElement CountdownTimer, {
        deadline: container.dataset.deadline
    }