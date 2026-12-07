import type { BlockingInterval } from './availability';
import { initCustomSelects } from './custom-select';
import { initDatepickers } from './datepicker';
import { initPhoneInputs } from './phone-mask';

export function initZippioFormWidgets(root: ParentNode, intervals: BlockingInterval[] = []): void {
  initCustomSelects(root);
  initDatepickers(root, intervals);
  initPhoneInputs(root);
}