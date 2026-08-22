export interface ParsedTable {
  headers: string[]
  values: string[]
  rows?: string[][]
}

export function parseMessageTable(
  body: string,
): ParsedTable | null {
  const text = body.trim()

  if (!text) {
    return null
  }

  const regex =
    /([A-Za-z][A-Za-z0-9 _-]{0,30})\s*:\s*(.*?)(?=\s+[A-Za-z][A-Za-z0-9 _-]{0,30}\s*:|$)/g

  const headers: string[] = []
  const values: string[] = []

  let match: RegExpExecArray | null

  while ((match = regex.exec(text)) !== null) {
    const key = match[1].trim()
    const value = match[2].trim()

    if (key && value) {
      headers.push(key)
      values.push(value)
    }
  }

  // At least 2 key:value pairs are required
  // to consider this a table.
  if (headers.length < 2) {
    return null
  }

  /*
   * The original Chatify table format contains
   * one row of values.
   *
   * Example:
   *
   * headers = ["Name", "Age"]
   * values  = ["Akansha", "22"]
   *
   * We convert it to:
   *
   * rows = [
   *   ["Akansha", "22"]
   * ]
   */
  const rows: string[][] = [values]

  return {
    headers,
    values,
    rows,
  }
}