import { Button,Stack,Typography } from '@mui/material';
import * as React from 'react';
import { classWithModifiers,Modifiers } from 'utils/css';
import { present } from 'utils/string';
import { Spinner } from './spinner';

interface Props {
  disabled: boolean;
  extraClasses: string[];
  href?: string;
  icon?: string;
  /**
   * Changes icon to spinner and disables the button (implies `disabled`).
   */
  isBusy: boolean;
  isSubmit: boolean;
  modifiers?: Modifiers;
  props: React.HTMLAttributes<HTMLElement>&Partial<Record<`data-${string}`,string|number>>;
  text?: {
    bottom?: string;
    top: React.ReactNode;
  }|string;
}

export default class BigButton extends React.Component<Props> {
  static readonly defaultProps={
    disabled: false,
    extraClasses: [],
    isBusy: false,
    isSubmit: false,
    props: {},
  };

  get disabled() {
    return this.props.disabled||this.props.isBusy;
  }

  get text() {
    if(this.props.text==null) {
      return null;
    }

    if(typeof this.props.text==='string') {
      return {
        top: this.props.text,
      };
    }

    return this.props.text;
  }

  render() {
    let blockClass=classWithModifiers('btn-ds-big',this.props.modifiers,{ disabled: this.disabled });
    if(this.props.extraClasses!=null) {
      blockClass+=` ${this.props.extraClasses.join(' ')}`;
    }

    if(this.disabled) {
      return (
        <span className={blockClass} {...this.props.props} onClick={undefined}>
          {this.renderChildren()}
        </span>
      );
    }

    return present(this.props.href)
      ? (
        <a
          className={blockClass}
          href={this.props.href}
          {...this.props.props}
        >
          {this.renderChildren()}
        </a>
      ):(
        <button
          className={blockClass}
          type={this.props.isSubmit? 'submit':'button'}
          {...this.props.props}
        >
          {this.renderChildren()}
        </button>
      );
  }

  private renderChildren() {
    const text=this.text;

    return (
      <Button variant="contained" className={classWithModifiers('btn-ds-big__content',{ center: text==null||this.props.icon==null })}>
        <Stack direction={"row"} justifyContent="space-between" alignItems={"center"}>
        {text!=null&&(
          <Stack>
            <Typography variant="subtitle1" component="span">{text.top}</Typography>
            {'bottom' in text&&text.bottom!=null&&(
              <Typography variant="subtitle2" component="span">{text.bottom}</Typography>
            )}
          </Stack>
        )}
        {this.props.icon!=null&&(
          <span className='fa fa-fw'>
              {this.props.isBusy? <Spinner modifiers='center-inline' />:<span className={this.props.icon} />}
            </span>
          )}
        </Stack>
      </Button>
    );
  }
}