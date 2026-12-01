import { ref } from 'vue';
import { useRootStore } from '@/stores/root';
import userService from '@/services/user.service';
import type { User, CreateUserPayload, UpdateUserPayload, ProfilePayload, UpdatePasswordPayload } from '@/types';

export function useUser() {
  const rootStore = useRootStore();

  const user = ref<User | null>(null);
  const isLoading = ref<boolean>(false);
  const isSubmitting = ref<boolean>(false);
  const errorMessage = ref<string | null>(null);

  const fetchUser = async (id: number): Promise<boolean> => {
    isLoading.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.getUser(id);

      if (response?.success) {
        user.value = response.data ?? null;
        return true;
      } else {
        errorMessage.value = response.message || 'Load user error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Load user error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isLoading.value = false;
    }
  };

  const createUser = async (payload: CreateUserPayload): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.createUser(payload);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'User created successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Create user error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Create user error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  const updateUser = async (id: number, payload: UpdateUserPayload): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.updateUser(id, payload);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'User updated successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Update user error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Update user error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  const updateProfile = async (payload: ProfilePayload): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.updateProfile(payload);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'Profile updated successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Update profile error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Update profile error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  const updatePassword = async (payload: UpdatePasswordPayload): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.updatePassword(payload);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'Password updated successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Update password error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Update password error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  const cancelSubscription = async (): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.cancelSubscription();

      if (response?.success) {
        user.value = response.data ?? null;
        rootStore.setNotify({ type: 'success', message: 'Subscription cancelled successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Cancel subscription error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Cancel subscription error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  return {
    user,
    isLoading,
    isSubmitting,
    errorMessage,
    fetchUser,
    createUser,
    updateUser,
    updateProfile,
    updatePassword,
    cancelSubscription,
  };
}
