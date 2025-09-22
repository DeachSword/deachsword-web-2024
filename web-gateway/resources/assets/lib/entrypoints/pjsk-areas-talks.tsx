import Main from 'pjsk/areas-talks/main'
import core from 'ds-core-singleton';
import React from 'react';


core.reactTurbolinks.register('pjsk-areas-talks',(container: HTMLElement,newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})