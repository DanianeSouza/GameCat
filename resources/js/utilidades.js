/**
 * Pequenas funções usadas em vários módulos (antes estavam copiadas em
 * cada ficheiro).
 */

/** A pessoa pediu ao sistema para reduzir animações. */
export const reduzirMovimento = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Token CSRF da página (meta csrf-token do layout), para pedidos fetch. */
export const tokenCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
