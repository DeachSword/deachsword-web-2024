import Main from 'pjsk/common/main'
import core from 'ds-core-singleton';
import React from 'react';


core.reactTurbolinks.register('pjsk-common', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})