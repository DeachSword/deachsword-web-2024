import Main from 'd4dj/card-list/v2/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('card-list', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})