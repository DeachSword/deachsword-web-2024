import Main from 'soa/card-list/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('card-list', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})