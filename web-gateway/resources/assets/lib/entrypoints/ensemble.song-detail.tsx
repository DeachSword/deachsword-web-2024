import Main from 'ensemble/song-detail/main'
import core from 'ds-core-singleton';
import React from 'react';


core.reactTurbolinks.register('song-detail', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})