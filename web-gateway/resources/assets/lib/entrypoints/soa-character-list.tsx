import Main from 'soa/character-list/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('character-list', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})