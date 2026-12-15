/**
 * Small wrapper around fetch for the Symfony API.
 * The session cookie is sent by the browser: this code never sees the token.
 */

const DEFAULT_MESSAGE = "Une erreur est survenue. Réessayez dans quelques instants.";

/** Error raised for every failed request, with a message that can be shown to the visitor. */
export class ApiError extends Error {
  /**
   * @param {number} status HTTP status, or 0 when the server cannot be reached
   * @param {string} message text in French
   * @param {Record<string, string>} fields validation message of each refused field
   */
  constructor(status, message, fields = {}) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.fields = fields;
  }
}

let onSessionExpired = () => {};

/** Registers what to do when the API answers that the session is over. */
export function setSessionExpiredHandler(handler) {
  onSessionExpired = handler;
}

/**
 * @param {string} method HTTP method
 * @param {string} path path after /api, with a leading slash
 * @param {object|FormData} [body] sent as JSON, or as a form when it contains a file
 * @param {string} [accept] expected format of the answer
 * @returns {Promise<any>} decoded answer, or null when it is empty
 */
export async function request(method, path, body, accept = "application/json") {
  const options = {
    method,
    headers: { Accept: accept },
    credentials: "same-origin",
  };
  if (body instanceof FormData) {
    // The browser sets the content type itself, with the boundary of the form.
    options.body = body;
  } else if (body) {
    options.headers["Content-Type"] =
      method === "PATCH" ? "application/merge-patch+json" : "application/json";
    options.body = JSON.stringify(body);
  }

  let response;
  try {
    response = await fetch(`/api${path}`, options);
  } catch {
    throw new ApiError(0, "Le serveur est injoignable. Vérifiez votre connexion.");
  }

  const text = await response.text();
  const data = parseJson(text);
  if (response.ok) {
    return data;
  }

  // A refused login also answers 401, but there is no session to close yet.
  if (response.status === 401 && path !== "/login") {
    onSessionExpired();
    throw new ApiError(401, "Votre session a expiré. Reconnectez-vous.");
  }
  throw toApiError(response.status, data);
}

/**
 * Loads one page of a list, with the total needed by the pagination.
 *
 * @param {string} path path after /api
 * @param {Record<string, string|number|string[]|undefined>} [filters] empty values are ignored
 * @returns {Promise<{items: object[], total: number}>}
 */
export async function requestPage(path, filters = {}) {
  const query = new URLSearchParams(
    Object.entries(filters)
      .flatMap(([key, value]) => [value].flat().map((item) => [key, item]))
      .filter(([, value]) => value),
  );
  const page = await request("GET", `${path}?${query}`, undefined, "application/ld+json");
  return { items: page.member, total: page.totalItems };
}

function parseJson(text) {
  try {
    return text === "" ? null : JSON.parse(text);
  } catch {
    // For example an HTML page sent by a proxy.
    return null;
  }
}

function toApiError(status, data) {
  if (status === 422 && Array.isArray(data?.violations)) {
    const fields = {};
    for (const { propertyPath, message } of data.violations) {
      fields[propertyPath] ??= message;
    }
    return new ApiError(status, "Certaines informations sont incorrectes.", fields);
  }
  // Server errors may contain technical details: never show them.
  const message = status < 500 ? (data?.message ?? data?.detail) : undefined;
  return new ApiError(status, message || DEFAULT_MESSAGE);
}
