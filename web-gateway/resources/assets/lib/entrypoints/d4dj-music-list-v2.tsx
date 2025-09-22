import Main from 'd4dj/music-list-v2/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('music-list-v2', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})