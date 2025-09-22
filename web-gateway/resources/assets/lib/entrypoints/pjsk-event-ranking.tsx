import Main from 'pjsk/event-ranking/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('event-ranking', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})