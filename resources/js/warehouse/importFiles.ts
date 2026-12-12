/**
 * The CSV import's first step, «Ֆայլեր» (C7, B-IMPORT-2, -5, -9 — AS-017): the three kinds, one `.csv` each, at least
 * one to go on; each refusal of the server shown on its kind (G-UX-05), the others above the steps' content; a sample
 * per kind. Pure, so Vitest holds it (`__tests__/import-files.test.ts`).
 */
export const IMPORT_KINDS = ['parts', 'materials', 'accessories'] as const
export type ImportKind = (typeof IMPORT_KINDS)[number]
export type ImportFiles = Record<ImportKind, File | null>

export const noFiles = (): ImportFiles => ({ parts: null, materials: null, accessories: null })

/** «Ստուգել ֆայլերը» is on only with a file chosen (B-IMPORT-2). */
export const canCheck = (files: ImportFiles): boolean => IMPORT_KINDS.some((k) => files[k] !== null)

/** The fields the dry run sends: `apply` and only the chosen files. */
export function checkData(files: ImportFiles): Record<string, File | boolean> {
  const data: Record<string, File | boolean> = { apply: false }
  for (const k of IMPORT_KINDS) if (files[k]) data[k] = files[k]
  return data
}

/** 5 MB a file (B-IMPORT-2): the window refuses a larger one under its kind before sending it (the server checks again). */
export const MAX_FILE_BYTES = 5 * 1024 * 1024
export const oversized = (files: ImportFiles): ImportKind[] => IMPORT_KINDS.filter((k) => (files[k]?.size ?? 0) > MAX_FILE_BYTES)

/** «Ներբեռնել նմուշ» (B-IMPORT-9). */
export const sampleUrl = (kind: ImportKind): string => `/warehouse/import/sample/${kind}`

/** The importer names a row's file (`parts.csv`); the window names its kind. */
export function kindOfFile(file: string): ImportKind | null {
  const k = file.replace(/\.csv$/, '')
  return (IMPORT_KINDS as readonly string[]).includes(k) ? (k as ImportKind) : null
}

/** The server's refusals split: each kind's under its file, the rest (the apply's, the token's) in one line. */
export function splitErrors(errors: Record<string, string | undefined>): { kinds: Partial<Record<ImportKind, string>>; other: string | null } {
  const kinds: Partial<Record<ImportKind, string>> = {}
  let other: string | null = null
  for (const [key, msg] of Object.entries(errors)) {
    if (!msg) continue
    if ((IMPORT_KINDS as readonly string[]).includes(key)) kinds[key as ImportKind] = msg
    else other ??= msg
  }
  return { kinds, other }
}
