import Main from 'soa/gvg-ranking/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('gvg-ranking', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})