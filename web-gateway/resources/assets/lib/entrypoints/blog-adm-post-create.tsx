import Main from 'blog/blog-adm-post-create/main'
import core from 'ds-core-singleton';
import * as React from 'react';


core.reactTurbolinks.register('blog-adm-post-create', (container: HTMLElement, newBody: HTMLElement) => {
    return <Main container={container} newBody={newBody} />
})