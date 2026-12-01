import { ref } from 'vue';
import { useRootStore } from '@/stores/root';
import userService from '@/services/user.service';
import type { ApiResponse, User, UsersQueryParams } from '@/types';

export function useUsers() {
  const rootStore = useRootStore();

  const users = ref<User[]>([]);
  const pagination = ref<ApiResponse['pagination'] | null>(null);
  const isLoading = ref<boolean>(false);
  const isSubmitting = ref<boolean>(false);
  const errorMessage = ref<string | null>(null);

  const fetchUsers = async (params: UsersQueryParams): Promise<boolean> => {
    isLoading.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.getUsers(params);

      if (response?.success) {
        users.value = response.data ?? [];
        pagination.value = response.pagination ?? null;
        return true;
      } else {
        errorMessage.value = response.message || 'Load users error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Load users error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isLoading.value = false;
    }
  };

  const deleteUser = async (id: number): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.deleteUser(id);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'User deleted successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Delete user error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Delete user error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  const batchDeleteUsers = async (ids: number[]): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.batchDeleteUsers(ids);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'Users deleted successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Delete users error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Delete users error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  const restoreUser = async (id: number): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.restoreUser(id);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'User restored successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Restore user error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Restore user error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  const batchRestoreUsers = async (ids: number[]): Promise<boolean> => {
    isSubmitting.value = true;
    errorMessage.value = null;

    try {
      const response = await userService.batchRestoreUsers(ids);

      if (response?.success) {
        rootStore.setNotify({ type: 'success', message: 'Users restored successfully' });
        return true;
      } else {
        errorMessage.value = response.message || 'Restore users error';
        rootStore.setNotify({ type: 'error', message: errorMessage.value });
        return false;
      }
    } catch (error: any) {
      errorMessage.value = error instanceof Error ? error.message : 'Restore users error';
      rootStore.setNotify({ type: 'error', message: errorMessage.value });
      return false;
    } finally {
      isSubmitting.value = false;
    }
  };

  return {
    users,
    pagination,
    isLoading,
    isSubmitting,
    errorMessage,
    fetchUsers,
    deleteUser,
    batchDeleteUsers,
    restoreUser,
    batchRestoreUsers,
  };
}
