import type { App } from 'vue';
import Inputmask from 'inputmask';

Inputmask.extendDefaults({
  showMaskOnHover: false,
});

Inputmask.extendAliases({
  phone: {
    mask: '+61 999 999 999',
    placeholder: '_',
    onBeforeMask: (value: string): string => {
      value = value.replace(/[^\d;]/g, '')
      if (value.length == 11 && (value.substring(0, 1) == '8' || value.substring(0, 1) == '7')) {
        value = value.substring(1);
      }
      return value;
    },
  },
});

interface InputmaskBinding {
  value: string | object;
}

interface TriggerInputEvent extends Event {
  bubbles: boolean;
  cancelable: boolean;
}

declare global {
  interface HTMLElement {
    __vueClickEventHandler__?: (event: Event) => void;
  }
}

export default {
  install(app: App) {
    app.directive('inputmask', {
      beforeMount(el: HTMLElement, binding: InputmaskBinding) {
        function triggerInput(this: HTMLElement) {
          const event: TriggerInputEvent = new Event('input', {
            bubbles: true,
            cancelable: true,
          });
          this.dispatchEvent(event);
        }

        if (typeof binding.value === 'string') {
          Inputmask(binding.value).mask(el);
        } else {
          Inputmask(binding.value).mask(el);
        }

        el.addEventListener('paste', triggerInput);
        el.addEventListener('cut', triggerInput);
      },
    });
  }
};
