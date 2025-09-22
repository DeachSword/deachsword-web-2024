import Main from 'blog/post-viewer/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('post-viewer', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})