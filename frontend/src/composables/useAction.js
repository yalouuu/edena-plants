import { computed, reactive, ref, shallowRef } from "vue";

/**
 * Follows the sending of a form: pending, refused or done.
 *
 * Returns a reactive object: use it as a whole (action.error), never destructured.
 *
 * @param {(...args: any[]) => Promise<any>} send
 */
export function useAction(send) {
  const isPending = ref(false);
  const isDone = ref(false);
  const error = shallowRef(null);
  const fieldErrors = computed(() => error.value?.fields ?? {});

  /** @returns {Promise<boolean>} true when the API accepted the request */
  async function run(...args) {
    // Protects against a double click.
    if (isPending.value) return false;
    isPending.value = true;
    isDone.value = false;
    error.value = null;
    try {
      await send(...args);
      isDone.value = true;
    } catch (failure) {
      error.value = failure;
    } finally {
      isPending.value = false;
    }
    return isDone.value;
  }

  /** Forgets the previous result, for a form that opens again. */
  function reset() {
    isDone.value = false;
    error.value = null;
  }

  return reactive({ isPending, isDone, error, fieldErrors, run, reset });
}
