import core from 'ds-core-singleton';
import { KeyboardEvent } from 'react';

export enum InputEventType {
  Cancel = 'cancel',
  Submit = 'submit',
}

export type TextAreaCallback = (type: InputEventType | null, event: KeyboardEvent<HTMLTextAreaElement>) => void;

export function makeTextAreaHandler(callback: TextAreaCallback) {
  return (event: KeyboardEvent<HTMLTextAreaElement>) => {
    let type: InputEventType | null = null;

    if (event.key === 'Escape') {
      type = InputEventType.Cancel;
    } else if (event.key === 'Enter' && !event.shiftKey && core.windowSize.isDesktop) {
      event.preventDefault();
      type = InputEventType.Submit;
    }

    callback(type, event);
  };
}