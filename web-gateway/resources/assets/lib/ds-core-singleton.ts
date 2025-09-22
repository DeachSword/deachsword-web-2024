import DsCore from 'ds-core';

declare global {
  interface Window {
    dsCore: DsCore;
  }
}

const core = new DsCore();
window.dsCore = core;

export default core;