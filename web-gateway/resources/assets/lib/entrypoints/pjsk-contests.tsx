import Main from 'pjsk/contests/main'
import core from 'ds-core-singleton';
import React from 'react';


core.reactTurbolinks.register('pjsk-contests', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})