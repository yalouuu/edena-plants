import { ref, shallowRef } from "vue";

/**
 * Follows a request from loading to success or failure.
 *
 * Answers can arrive in the wrong order when filters change quickly: only the latest one is kept.
 *
 * @template T
 * @param {(...args: any[]) => Promise<T>} send
 */
export function useRequest(send) {
  const data = shallowRef(null);
  const error = shallowRef(null);
  const isLoading = ref(false);
  let latestCall = 0;

  async function load(...args) {
    const call = ++latestCall;
    isLoading.value = true;
    error.value = null;
    try {
      const result = await send(...args);
      if (call === latestCall) data.value = result;
    } catch (failure) {
      if (call === latestCall) error.value = failure;
    } finally {
      if (call === latestCall) isLoading.value = false;
    }
  }

  return { data, error, isLoading, load };
}
