import * as React from 'react';
import { classWithModifiers,Modifiers } from 'utils/css';

interface Props {
    modifiers?: Modifiers;
}

export function Spinner(props: Props) {
    return (
        <span
            className={classWithModifiers('la-ball-clip-rotate',props.modifiers)}
        />
    );
}