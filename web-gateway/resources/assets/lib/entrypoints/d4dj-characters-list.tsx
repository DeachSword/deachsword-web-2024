import Main from 'd4dj/chara-list/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('chara-list-model', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})