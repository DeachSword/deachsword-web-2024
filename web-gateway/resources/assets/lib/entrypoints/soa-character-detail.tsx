import Main from 'soa/character-detail/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('character-detail', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})