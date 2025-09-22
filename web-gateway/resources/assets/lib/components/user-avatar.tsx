import { Avatar } from '@mui/material';
import * as React from 'react';
import { classWithModifiers,Modifiers,urlPresence } from 'utils/css';

interface UserForAvatarJson {
    // TODO: make non-optional; existing coffeescript passes {} for guest user.
    picture?: string|null;
    avatar_url?: string|null;
}

interface Props {
    modifiers?: Modifiers;
    user?: UserForAvatarJson;
}

export default function UserAvatar(props: Props) {
    return (
        <Avatar className={classWithModifiers('avatar','guest',props.modifiers)} src={props.user?.picture??props.user?.avatar_url} />
    );
}