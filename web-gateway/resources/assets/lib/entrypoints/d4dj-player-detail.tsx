import Main from 'd4dj/player-detail/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('player-detail', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})