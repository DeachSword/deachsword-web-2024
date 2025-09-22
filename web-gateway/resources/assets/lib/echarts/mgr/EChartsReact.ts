import * as echarts from 'echarts';
import { EChartsReactProps, EChartsOption, EChartsInstance } from './EChartsReactProps';
import EChartsReactCore from './EChartsReactCore';

export type { EChartsReactProps, EChartsOption, EChartsInstance };

// export the Component the echarts Object.
export default class EChartsReact extends EChartsReactCore {
  constructor(props: EChartsReactProps) {
    super(props);

    // 初始化为 echarts 整个包
    this.echarts = echarts;
  }
}