/**
 * Form rules shared by the login and registration forms.
 * The API applies the same rules: these checks only give faster feedback.
 */

const EMAIL_PATTERN = /^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/;

/** @param {string} email */
export function isValidEmail(email) {
  return EMAIL_PATTERN.test(email);
}

/** Password policy. Each rule is shown to the user with its own status. */
export const PASSWORD_RULES = [
  { id: "length", label: "12 caractères minimum", test: (value) => value.length >= 12 },
  { id: "digit", label: "1 chiffre", test: (value) => /\d/.test(value) },
  {
    id: "special",
    label: "1 caractère spécial (! @ # $ ...)",
    test: (value) => /[^\p{L}\d\s]/u.test(value),
  },
  { id: "uppercase", label: "1 majuscule", test: (value) => /\p{Lu}/u.test(value) },
];
