import Main from 'd4dj/gacha-detail/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('gacha-detail', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})