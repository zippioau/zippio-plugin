export { default as Button } from './Button.vue';

export type ButtonVariants = {
  variant?: 'primary' | 'primary-outline' | 'secondary' | 'secondary-outline' | 'light' | 'ghost' | 'link';
  size?: 'default' | 'lg' | 'icon-sm' | 'icon';
};

export function buttonVariants(_options?: ButtonVariants): string {
  return 'ui-button';
}
