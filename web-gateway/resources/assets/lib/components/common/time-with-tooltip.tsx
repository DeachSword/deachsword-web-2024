import * as moment from 'moment';
import * as React from 'react';

interface Props {
    dateTime: string | number | moment.Moment;
    format?: string;
    relative?: boolean;
}

export default function TimeWithTooltip(props: Props) {
    const { dateTime, format = 'll', relative = false, ...otherProps } = props;
    const dateTime2 = typeof dateTime === 'number' ? dateTime.toString() : dateTime;

    const dateTimeAttr = typeof dateTime2 === 'string' ? dateTime2 : dateTime2.format();

    let className: string;
    let label = dateTimeAttr;

    if (relative) {
        className = 'js-timeago';
    } else {
        className = 'js-tooltip-time';

        const dateTimeMoment = typeof dateTime2 === 'string' ? moment(dateTime) : dateTime2;
        label = dateTimeMoment.format(format);
    }

    return (
        <time className={className} dateTime={dateTimeAttr} title={dateTimeAttr} {...otherProps}>
            {label}
        </time>
    );
}