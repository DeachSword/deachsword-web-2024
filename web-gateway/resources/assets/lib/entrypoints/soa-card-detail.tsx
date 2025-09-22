import Main from 'soa/card-detail/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('card-detail', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})